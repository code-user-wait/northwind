<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Media;
use App\Models\User;
use App\Services\ArticlePublisher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Probes the public <-> unlisted <-> password <-> private state machine and the
 * media visibility it drives. These assertions document the security boundary:
 * every downgrade must revoke anonymous media access immediately, without
 * waiting for a republish.
 */
class MediaVisibilityTransitionTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    private function upload(User $admin): Media
    {
        $this->actingAs($admin)
            ->post(route('admin.media.store'), [
                'image' => UploadedFile::fake()->image('shot.jpg', 800, 600),
                'alt' => '转化测试',
            ])
            ->assertCreated();

        return Media::query()->latest('id')->firstOrFail();
    }

    private function publishWith(Media $media, User $author, string $visibility = 'public', ?string $password = null): Article
    {
        $article = Article::factory()->create([
            'author_id' => $author->id,
            'slug' => 'transition-'.str()->lower(str()->random(8)),
            'visibility' => $visibility,
            'access_password_hash' => $password ? bcrypt($password) : null,
        ]);

        $article->draft()->create([
            'title' => 'Transition post',
            'body_markdown' => 'Body with ![shot](media:'.$media->uuid.')',
            'featured_media_id' => $media->id,
            'revision' => 1,
            'updated_by' => $author->id,
        ]);

        app(ArticlePublisher::class)->publish($article, 1, $author);

        return $article->fresh();
    }

    private function patchVisibility(Article $article, User $admin, array $meta): void
    {
        $this->actingAs($admin)
            ->patchJson(route('admin.articles.draft', $article), array_merge([
                'title' => $article->draft->title,
                'body_markdown' => $article->draft->body_markdown,
                'featured_media_id' => $article->draft->featured_media_id,
                'base_revision' => $article->draft->revision,
            ], $meta))
            ->assertOk();
    }

    public function test_public_to_password_revokes_media_before_republish(): void
    {
        Storage::fake('local');
        $admin = $this->admin();
        $media = $this->upload($admin);
        $article = $this->publishWith($media, $admin);

        $this->get('/'.$article->canonical_path)->assertOk();
        $this->get('/media/'.$media->uuid)->assertOk();

        $this->patchVisibility($article, $admin, [
            'visibility' => 'password',
            'access_password' => 'secret123',
        ]);

        auth()->logout();

        $this->get('/media/'.$media->uuid)->assertNotFound();
        $this->get('/'.$article->canonical_path)
            ->assertOk()
            ->assertDontSee('Body with');
        $this->get('/feed')->assertDontSee('Transition post');
    }

    public function test_public_to_private_revokes_media_and_page(): void
    {
        Storage::fake('local');
        $admin = $this->admin();
        $media = $this->upload($admin);
        $article = $this->publishWith($media, $admin);

        $this->patchVisibility($article, $admin, ['visibility' => 'private']);

        auth()->logout();

        $this->get('/media/'.$media->uuid)->assertNotFound();
        $this->get('/'.$article->canonical_path)->assertNotFound();
    }

    public function test_password_to_public_exposes_body_but_media_derivative_is_stale(): void
    {
        Storage::fake('local');
        $admin = $this->admin();
        $media = $this->upload($admin);
        $article = $this->publishWith($media, $admin, 'password', 'secret123');

        auth()->logout();
        $this->get('/media/'.$media->uuid)->assertNotFound();

        $this->patchVisibility($article, $admin, ['visibility' => 'public']);

        auth()->logout();

        // The page is public immediately, but the media was never promoted.
        // This produces a broken <img> for every anonymous reader.
        $this->get('/'.$article->canonical_path)
            ->assertOk()
            ->assertSee('/media/'.$media->uuid);
        $this->get('/media/'.$media->uuid)->assertNotFound();

        $media->refresh();
        $this->assertSame('private', $media->status);
        $this->assertNull($media->public_path);
    }

    public function test_republish_after_visibility_change_promotes_media(): void
    {
        Storage::fake('local');
        $admin = $this->admin();
        $media = $this->upload($admin);
        $article = $this->publishWith($media, $admin, 'password', 'secret123');

        $this->patchVisibility($article, $admin, ['visibility' => 'public']);

        $article->refresh();
        $draft = $article->draft;
        $draft->forceFill(['revision' => $draft->revision + 1])->save();

        app(ArticlePublisher::class)->publish($article, $draft->revision, $admin);

        auth()->logout();
        $this->get('/media/'.$media->uuid)->assertOk();
    }

    public function test_media_referenced_only_by_an_old_version_stays_public(): void
    {
        Storage::fake('local');
        $admin = $this->admin();
        $media = $this->upload($admin);
        $article = $this->publishWith($media, $admin);

        $article->refresh();
        $draft = $article->draft;
        $draft->forceFill([
            'body_markdown' => 'Body without the shot.',
            'featured_media_id' => null,
            'revision' => $draft->revision + 1,
        ])->save();

        app(ArticlePublisher::class)->publish($article, $draft->revision, $admin);

        auth()->logout();

        // Documented behaviour: an orphaned derivative from v1 is still served.
        $this->get('/media/'.$media->uuid)->assertOk();
        $this->get('/'.$article->fresh()->canonical_path)->assertDontSee('/media/'.$media->uuid);
    }

    public function test_unlocking_one_password_article_does_not_expose_another(): void
    {
        Storage::fake('local');
        $admin = $this->admin();
        $first = $this->upload($admin);
        $second = $this->upload($admin);

        $a = $this->publishWith($first, $admin, 'password', 'secret123');
        $b = $this->publishWith($second, $admin, 'password', 'other456');

        auth()->logout();

        $this->post(route('article.unlock', $a), ['password' => 'secret123'])
            ->assertRedirect();

        $this->get('/media/'.$first->uuid)->assertOk();
        $this->get('/media/'.$second->uuid)->assertNotFound();
        $this->get('/'.$b->canonical_path)->assertOk()->assertDontSee('Body with');
    }

    public function test_draft_only_media_never_becomes_public(): void
    {
        Storage::fake('local');
        $admin = $this->admin();
        $media = $this->upload($admin);

        $article = Article::factory()->create([
            'author_id' => $admin->id,
            'slug' => 'draft-only',
        ]);

        $article->draft()->create([
            'title' => 'Draft only',
            'body_markdown' => '![x](media:'.$media->uuid.')',
            'revision' => 1,
            'updated_by' => $admin->id,
        ]);

        $this->actingAs($admin)->patchJson(route('admin.articles.draft', $article), [
            'title' => 'Draft only',
            'body_markdown' => '![x](media:'.$media->uuid.')',
            'base_revision' => 1,
        ])->assertOk();

        auth()->logout();
        $this->get('/media/'.$media->uuid)->assertNotFound();
    }
}