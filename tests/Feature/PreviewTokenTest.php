<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Media;
use App\Models\PreviewToken;
use App\Models\User;
use App\Services\ArticlePublisher;
use App\Services\MediaLibrary;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class PreviewTokenTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    private function makeArticle(User $author, string $title = 'Draft title', string $body = 'Draft body'): Article
    {
        $article = Article::factory()->create([
            'author_id' => $author->id,
            'slug' => 'post-'.Str::lower(Str::random(10)),
        ]);

        $article->draft()->create([
            'title' => $title,
            'excerpt' => 'Draft excerpt',
            'body_markdown' => $body,
            'revision' => 1,
            'updated_by' => $author->id,
        ]);

        return $article;
    }

    private function issueLink(User $admin, Article $article, ?int $versionId = null): string
    {
        $this->actingAs($admin)
            ->post(
                route('admin.articles.preview-tokens.store', $article),
                $versionId ? ['version_id' => $versionId] : [],
            )
            ->assertRedirect()
            ->assertSessionHas('preview_link');

        $link = session('preview_link');

        $this->assertIsString($link);

        return (string) parse_url($link, PHP_URL_PATH);
    }

    private function makeMedia(User $uploader): Media
    {
        Storage::fake('local');

        $uuid = (string) Str::uuid();
        $path = 'media/originals/'.$uuid.'.webp';
        $binary = 'fake-webp-bytes';

        Storage::disk('local')->put($path, $binary);

        return Media::create([
            'uuid' => $uuid,
            'uploader_id' => $uploader->id,
            'original_path' => $path,
            'public_path' => null,
            'mime' => 'image/webp',
            'width' => 10,
            'height' => 10,
            'bytes' => strlen($binary),
            'checksum' => hash('sha256', $binary),
            'status' => 'private',
        ]);
    }

    public function test_admin_can_share_the_latest_draft_without_login(): void
    {
        $admin = $this->admin();
        $article = $this->makeArticle($admin, 'Unpublished draft', 'Draft body text.');

        $path = $this->issueLink($admin, $article);

        auth()->logout();

        $this->get('/posts/'.$article->slug)->assertNotFound();

        $this->get($path)
            ->assertOk()
            ->assertSee('Unpublished draft')
            ->assertSee('Draft body text.')
            ->assertSee('预览链接');
    }

    public function test_preview_link_can_target_a_specific_version(): void
    {
        $admin = $this->admin();
        $article = $this->makeArticle($admin, 'Versioned title', 'Published body v1.');

        app(ArticlePublisher::class)->publish($article, 1, $admin);

        $article->refresh();
        $version = $article->publishedVersion;

        $article->draft()->update(['body_markdown' => 'New draft body.', 'revision' => 2]);

        $path = $this->issueLink($admin, $article, $version->id);

        auth()->logout();

        $this->get($path)
            ->assertOk()
            ->assertSee('Published body v1.')
            ->assertDontSee('New draft body.');
    }

    public function test_expired_token_is_not_found(): void
    {
        $admin = $this->admin();
        $article = $this->makeArticle($admin);
        $path = $this->issueLink($admin, $article);

        PreviewToken::query()->update(['expires_at' => now()->subMinute()]);

        auth()->logout();

        $this->get($path)->assertNotFound();
    }

    public function test_revoked_token_is_not_found(): void
    {
        $admin = $this->admin();
        $article = $this->makeArticle($admin);
        $path = $this->issueLink($admin, $article);

        $token = PreviewToken::query()->firstOrFail();

        $this->actingAs($admin)
            ->delete(route('admin.articles.preview-tokens.destroy', [$article, $token]))
            ->assertRedirect();

        $this->assertNotNull($token->fresh()->revoked_at);

        auth()->logout();

        $this->get($path)->assertNotFound();
    }

    public function test_unknown_token_is_not_found(): void
    {
        $this->get('/preview/'.Str::random(48))->assertNotFound();
    }

    public function test_preview_page_is_noindex_and_not_cached(): void
    {
        $admin = $this->admin();
        $article = $this->makeArticle($admin);
        $path = $this->issueLink($admin, $article);

        $response = $this->get($path);

        $response->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertHeader('Referrer-Policy', 'no-referrer');

        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
    }

    public function test_preview_link_does_not_grant_admin_access(): void
    {
        $admin = $this->admin();
        $article = $this->makeArticle($admin);
        $path = $this->issueLink($admin, $article);

        auth()->logout();

        $this->get($path)->assertOk();
        $this->get('/admin')->assertRedirect(route('login'));
    }

    public function test_preview_link_serves_draft_media_only_after_visiting_the_page(): void
    {
        $admin = $this->admin();
        $media = $this->makeMedia($admin);

        $article = $this->makeArticle($admin, 'Media draft', '![Alt](media:'.$media->uuid.')');
        app(MediaLibrary::class)->syncDraft($article->draft()->firstOrFail());

        $path = $this->issueLink($admin, $article);

        auth()->logout();

        $this->get('/media/'.$media->uuid)->assertNotFound();

        $this->get($path)
            ->assertOk()
            ->assertSee('/media/'.$media->uuid);

        $this->get('/media/'.$media->uuid)->assertOk();
    }

    public function test_preview_link_does_not_expose_media_from_another_article(): void
    {
        $admin = $this->admin();
        $media = $this->makeMedia($admin);

        $withMedia = $this->makeArticle($admin, 'Has media', '![Alt](media:'.$media->uuid.')');
        app(MediaLibrary::class)->syncDraft($withMedia->draft()->firstOrFail());

        $other = $this->makeArticle($admin, 'No media', 'Plain body.');
        $path = $this->issueLink($admin, $other);

        auth()->logout();

        $this->get($path)->assertOk();

        $this->get('/media/'.$media->uuid)->assertNotFound();
    }

    public function test_author_cannot_issue_a_token_for_someone_elses_article(): void
    {
        $admin = $this->admin();
        $article = $this->makeArticle($admin);
        $otherAuthor = User::factory()->create();

        $this->actingAs($otherAuthor)
            ->post(route('admin.articles.preview-tokens.store', $article))
            ->assertNotFound();

        $this->assertDatabaseCount('preview_tokens', 0);
    }

    public function test_editor_shows_the_share_panel_with_active_links(): void
    {
        $admin = $this->admin();
        $article = $this->makeArticle($admin);
        $this->issueLink($admin, $article);

        $this->actingAs($admin)
            ->get(route('admin.articles.edit', $article))
            ->assertOk()
            ->assertSee('分享预览')
            ->assertSee('最新草稿')
            ->assertSee('撤销');
    }

    public function test_plaintext_token_is_never_stored(): void
    {
        $admin = $this->admin();
        $article = $this->makeArticle($admin);
        $path = $this->issueLink($admin, $article);

        $plain = basename($path);

        $this->assertDatabaseMissing('preview_tokens', ['token_hash' => $plain]);
        $this->assertDatabaseHas('preview_tokens', ['token_hash' => hash('sha256', $plain)]);
    }
}
