<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Media;
use App\Models\MediaUsage;
use App\Models\User;
use App\Services\ArticlePublisher;
use App\Services\DraftWriter;
use App\Services\MediaAccess;
use App\Services\PreviewTokens;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MediaTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    private function upload(User $uploader, string $alt = '测试图片'): Media
    {
        $this->actingAs($uploader)
            ->post(route('admin.media.store'), [
                'image' => UploadedFile::fake()->image('cover.jpg', 1200, 800),
                'alt' => $alt,
            ])
            ->assertCreated()
            ->assertJsonPath('alt', $alt);

        return Media::query()->latest('id')->firstOrFail();
    }

    public function test_upload_reencodes_an_image_and_keeps_the_original_private(): void
    {
        Storage::fake('local');
        $admin = $this->admin();
        $media = $this->upload($admin);

        $this->assertSame('private', $media->status);
        $this->assertSame('image/webp', $media->mime);
        $this->assertNull($media->public_path);
        Storage::disk('local')->assertExists($media->original_path);

        auth()->logout();
        $this->get('/media/'.$media->uuid)->assertNotFound();

        $this->actingAs($admin)
            ->get('/media/'.$media->uuid)
            ->assertOk()
            ->assertHeader('Content-Type', 'image/webp');
    }

    public function test_publishing_a_public_article_makes_only_referenced_media_public(): void
    {
        Storage::fake('local');
        $admin = $this->admin();
        $media = $this->upload($admin);

        $article = Article::factory()->create([
            'author_id' => $admin->id,
            'slug' => 'media-post',
        ]);

        $article->draft()->create([
            'title' => 'Media post',
            'body_markdown' => '![Alt](media:'.$media->uuid.')',
            'featured_media_id' => $media->id,
            'revision' => 1,
            'updated_by' => $admin->id,
        ]);

        app(ArticlePublisher::class)->publish($article, 1, $admin);

        $article->refresh();
        $media->refresh();

        $this->assertSame('public', $media->status);
        $this->assertNotNull($media->public_path);

        $this->get('/'.$article->canonical_path)
            ->assertOk()
            ->assertSee('/media/'.$media->uuid);

        $this->get('/media/'.$media->uuid)
            ->assertOk()
            ->assertHeader('Content-Type', 'image/webp');
    }

    public function test_media_is_not_public_when_the_article_is_password_protected(): void
    {
        Storage::fake('local');
        $admin = $this->admin();
        $media = $this->upload($admin);

        $article = Article::factory()->create([
            'author_id' => $admin->id,
            'slug' => 'private-media-post',
            'visibility' => 'password',
            'access_password_hash' => bcrypt('secret123'),
        ]);

        $article->draft()->create([
            'title' => 'Private media post',
            'body_markdown' => '![Alt](media:'.$media->uuid.')',
            'featured_media_id' => $media->id,
            'revision' => 1,
            'updated_by' => $admin->id,
        ]);

        app(ArticlePublisher::class)->publish($article, 1, $admin);

        auth()->logout();
        $this->get('/media/'.$media->uuid)->assertNotFound();

        $this->post(route('article.unlock', $article), ['password' => 'secret123'])
            ->assertRedirect();

        $this->get('/media/'.$media->uuid)
            ->assertOk()
            ->assertHeader('Content-Type', 'image/webp');
    }

    public static function mediaFields(): array
    {
        return [['featured_media_id'], ['body_markdown']];
    }

    #[DataProvider('mediaFields')]
    public function test_draft_rejects_media_outside_its_library_without_changing_the_revision(string $field): void
    {
        Storage::fake('local');
        $media = $this->upload($this->admin());
        $author = User::factory()->create();
        $article = Article::factory()->for($author, 'author')->create();
        $draft = $article->draft()->create(['title' => 'Original', 'body_markdown' => 'Text', 'revision' => 1]);
        $data = [$field => $field === 'featured_media_id' ? $media->id : '![cover](media:'.$media->uuid.')'];

        try {
            app(DraftWriter::class)->save($draft, 1, $data, $author);
            $this->fail('The attachment should have been rejected.');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey($field, $error->errors());
        }

        $this->assertSame(1, $draft->refresh()->revision);
        $this->assertSame('Original', $draft->title);
        $this->assertSame('Text', $draft->body_markdown);
        $this->assertNull($draft->featured_media_id);
        $this->assertFalse($media->usages()->exists());
    }

    public function test_publication_rechecks_stored_media_before_creating_a_version(): void
    {
        Storage::fake('local');
        $media = $this->upload($this->admin());
        $author = User::factory()->create();
        $article = Article::factory()->for($author, 'author')->create();
        $article->draft()->create([
            'title' => 'Imported draft',
            'body_markdown' => 'Text',
            'featured_media_id' => $media->id,
            'revision' => 1,
        ]);

        try {
            app(ArticlePublisher::class)->publish($article, 1, $author);
            $this->fail('Publication should have been rejected.');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('featured_media_id', $error->errors());
        }

        $this->assertFalse($article->versions()->exists());
        $this->assertFalse($article->refresh()->is_public);
        $this->assertNull($media->refresh()->public_path);
        $this->assertFalse($media->usages()->exists());
    }

    public function test_scheduled_publication_respects_a_change_in_media_ownership(): void
    {
        Storage::fake('local');
        $author = User::factory()->create();
        $media = $this->upload($author);
        $article = Article::factory()->for($author, 'author')->create();
        $article->draft()->create([
            'title' => 'Scheduled post',
            'body_markdown' => 'Text',
            'featured_media_id' => $media->id,
            'revision' => 1,
        ]);

        $publisher = app(ArticlePublisher::class);
        $version = $publisher->schedule($article, 1, now()->toImmutable()->addHour(), $author);
        $media->update(['uploader_id' => null]);
        $this->travel(2)->hours();

        try {
            $publisher->publishScheduled($article);
            $this->fail('The scheduled version should have been held back.');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('featured_media_id', $error->errors());
        }

        $this->assertSame($version->id, $article->refresh()->scheduled_version_id);
        $this->assertFalse($article->is_public);
        $this->assertNull($media->refresh()->public_path);
    }

    public function test_legacy_references_do_not_grant_media_access(): void
    {
        Storage::fake('local');
        $media = $this->upload($this->admin());
        $author = User::factory()->create();
        $article = Article::factory()->for($author, 'author')->create();
        $draft = $article->draft()->create(['title' => 'Post', 'body_markdown' => 'Text', 'revision' => 1]);
        $version = app(ArticlePublisher::class)->publish($article, 1, $author);

        foreach (['draft' => $draft, 'version' => $version] as $type => $owner) {
            MediaUsage::create([
                'media_id' => $media->id,
                'owner_type' => $type,
                'owner_id' => $owner->id,
                'role' => 'featured',
            ]);
            session([PreviewTokens::SESSION_KEY => [$type.':'.$owner->id => now()->addHour()->timestamp]]);
            $this->assertFalse(app(MediaAccess::class)->visibleThroughPreviewSession($media));
        }

        $this->assertFalse(app(MediaAccess::class)->usedByPublicArticle($media));
        $this->actingAs($author)->get($media->url)->assertNotFound();
    }

    public function test_authors_can_publish_their_own_media(): void
    {
        Storage::fake('local');
        $author = User::factory()->create();
        $media = $this->upload($author);
        $article = Article::factory()->for($author, 'author')->create();
        $draft = $article->draft()->create(['title' => 'Post', 'body_markdown' => 'Text', 'revision' => 1]);
        $revision = app(DraftWriter::class)->save($draft, 1, [
            'title' => 'Post',
            'body_markdown' => '![photo](media:'.$media->uuid.')',
            'featured_media_id' => $media->id,
        ], $author);

        $this->assertSame(2, $media->usages()->count());
        app(ArticlePublisher::class)->publish($article, $revision, $author);
        auth()->logout();
        $this->get($media->url)->assertOk();
    }

    public function test_svg_uploads_are_rejected(): void
    {
        Storage::fake('local');
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('admin.media.store'), [
                'image' => UploadedFile::fake()->create('x.svg', 20, 'image/svg+xml'),
            ], ['Accept' => 'application/json'])
            ->assertUnprocessable();
    }
}
