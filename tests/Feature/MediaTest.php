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

class MediaTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    private function upload(User $admin, string $alt = '测试图片'): Media
    {
        $this->actingAs($admin)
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
