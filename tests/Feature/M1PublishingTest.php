<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Category;
use App\Models\User;
use App\Services\SlugService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class M1PublishingTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    private function makeArticle(User $author, string $title = 'Old title', string $body = 'Old body'): Article
    {
        $article = Article::factory()->create([
            'author_id' => $author->id,
            'slug' => 'post-'.Str::lower(Str::random(10)),
        ]);

        $article->draft()->create([
            'title' => $title,
            'excerpt' => 'Old excerpt',
            'body_markdown' => $body,
            'revision' => 1,
            'updated_by' => $author->id,
        ]);

        return $article;
    }

    public function test_publishing_creates_an_immutable_version_and_public_page(): void
    {
        $admin = $this->admin();
        $article = $this->makeArticle($admin, 'First post', "## Hello\n\nFirst body.");

        $this->actingAs($admin)
            ->post(route('admin.articles.publish', $article), ['base_revision' => 1])
            ->assertRedirect();

        $article->refresh();

        $this->assertTrue($article->is_public);
        $this->assertSame(1, $article->version_counter);
        $this->assertSame('posts/'.$article->slug, $article->canonical_path);
        $this->assertDatabaseCount('article_versions', 1);

        $this->get('/'.$article->canonical_path)
            ->assertOk()
            ->assertSee('First post')
            ->assertSee('First body.');
    }

    public function test_editing_draft_after_publish_does_not_change_public_page(): void
    {
        $admin = $this->admin();
        $article = $this->makeArticle($admin, 'Published title', 'Published body.');

        $this->actingAs($admin)
            ->post(route('admin.articles.publish', $article), ['base_revision' => 1]);

        $article->refresh();

        $this->actingAs($admin)
            ->patchJson(route('admin.articles.draft', $article), [
                'title' => 'Draft title',
                'excerpt' => 'Draft excerpt',
                'body_markdown' => 'Draft body.',
                'base_revision' => 1,
            ])
            ->assertOk()
            ->assertJsonPath('revision', 2);

        $this->get('/'.$article->canonical_path)
            ->assertOk()
            ->assertSee('Published title')
            ->assertDontSee('Draft title');

        $this->actingAs($admin)
            ->get(route('admin.articles.preview', $article))
            ->assertOk()
            ->assertSee('Draft title')
            ->assertSee('Draft body.');

        $this->actingAs($admin)
            ->post(route('admin.articles.publish', $article), ['base_revision' => 2]);

        $this->get('/'.$article->canonical_path)
            ->assertOk()
            ->assertSee('Draft title')
            ->assertSee('Draft body.');
    }

    public function test_published_slug_cannot_be_changed_by_a_draft_request(): void
    {
        $admin = $this->admin();
        $article = $this->makeArticle($admin);

        $this->actingAs($admin)
            ->post(route('admin.articles.publish', $article), ['base_revision' => 1]);

        $original = $article->fresh()->slug;

        $this->actingAs($admin)
            ->patchJson(route('admin.articles.draft', $article), [
                'title' => 'Changed title',
                'slug' => 'hijacked-slug',
                'excerpt' => '',
                'body_markdown' => 'Body.',
                'base_revision' => 1,
            ])
            ->assertOk();

        $this->assertSame($original, $article->fresh()->slug);
    }

    public function test_slug_can_be_set_before_first_publish(): void
    {
        $admin = $this->admin();
        $article = $this->makeArticle($admin, '中文标题', 'Body.');

        $this->actingAs($admin)
            ->patchJson(route('admin.articles.draft', $article), [
                'title' => '中文标题',
                'slug' => 'readable-post',
                'excerpt' => '',
                'body_markdown' => 'Body.',
                'base_revision' => 1,
            ])
            ->assertOk();

        $this->assertSame('readable-post', $article->fresh()->slug);

        $this->actingAs($admin)
            ->post(route('admin.articles.publish', $article), ['base_revision' => 2]);

        $this->get('/posts/readable-post')->assertOk()->assertSee('中文标题');
    }

    public function test_restoring_a_version_only_changes_the_draft(): void
    {
        $admin = $this->admin();
        $article = $this->makeArticle($admin, 'Version one', 'Body one.');

        $this->actingAs($admin)
            ->post(route('admin.articles.publish', $article), ['base_revision' => 1]);

        $version = $article->versions()->firstOrFail();

        $this->actingAs($admin)
            ->patchJson(route('admin.articles.draft', $article), [
                'title' => 'Draft two',
                'excerpt' => '',
                'body_markdown' => 'Body two.',
                'base_revision' => 1,
            ])
            ->assertOk();

        $this->actingAs($admin)
            ->post(route('admin.articles.versions.restore', [$article, $version]))
            ->assertRedirect(route('admin.articles.edit', $article));

        $this->assertSame('Version one', $article->draft()->firstOrFail()->title);
        $this->assertSame('Version one', $article->fresh()->publishedVersion->title);
    }

    public function test_publish_uses_current_form_content_before_autosave(): void
    {
        $admin = $this->admin();
        $article = $this->makeArticle($admin, 'Old draft title', 'Old draft body.');

        $this->actingAs($admin)
            ->post(route('admin.articles.publish', $article), [
                'base_revision' => 1,
                'title' => 'Typed title',
                'excerpt' => 'Typed excerpt',
                'body_markdown' => 'Typed body.',
            ])
            ->assertRedirect();

        $this->get('/'.$article->fresh()->canonical_path)
            ->assertOk()
            ->assertSee('Typed title')
            ->assertSee('Typed body.');
    }

    public function test_publish_is_idempotent_for_the_same_draft_revision(): void
    {
        $admin = $this->admin();
        $article = $this->makeArticle($admin);

        $this->actingAs($admin)
            ->post(route('admin.articles.publish', $article), ['base_revision' => 1]);

        $this->actingAs($admin)
            ->post(route('admin.articles.publish', $article), ['base_revision' => 1]);

        $this->assertDatabaseCount('article_versions', 1);
    }

    public function test_stale_draft_save_returns_409(): void
    {
        $admin = $this->admin();
        $article = $this->makeArticle($admin);

        $this->actingAs($admin)
            ->patchJson(route('admin.articles.draft', $article), [
                'title' => 'Window A',
                'excerpt' => '',
                'body_markdown' => 'A',
                'base_revision' => 1,
            ])
            ->assertOk();

        $this->actingAs($admin)
            ->patchJson(route('admin.articles.draft', $article), [
                'title' => 'Window B',
                'excerpt' => '',
                'body_markdown' => 'B',
                'base_revision' => 1,
            ])
            ->assertStatus(409)
            ->assertJsonPath('revision', 2);
    }

    public function test_draft_is_not_public_and_preview_requires_login(): void
    {
        $admin = $this->admin();
        $article = $this->makeArticle($admin);

        $this->get('/posts/'.$article->slug)->assertNotFound();

        $this->get(route('admin.articles.preview', $article))
            ->assertRedirect(route('login'));

        $this->actingAs($admin)
            ->get(route('admin.articles.preview', $article))
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_preview_and_publish_strip_script_content(): void
    {
        $admin = $this->admin();
        $article = $this->makeArticle(
            $admin,
            'Safe title',
            "## Heading\n\n<script>alert(1)</script>\n\n[bad](javascript:alert(1))",
        );

        $this->actingAs($admin)
            ->post(route('admin.articles.publish', $article), ['base_revision' => 1]);

        $response = $this->get('/'.$article->fresh()->canonical_path);

        $response->assertOk();
        $response->assertDontSee('<script>alert', false);
        $response->assertDontSee('href="javascript:', false);
    }

    public function test_guest_cannot_open_the_admin_area_and_admin_can(): void
    {
        $admin = $this->admin();

        $this->get(route('admin.articles.index'))->assertRedirect(route('login'));

        $this->actingAs($admin)
            ->get(route('admin.articles.index'))
            ->assertOk()
            ->assertSee('新建文章');
    }

    public function test_slug_service_handles_chinese_titles_and_reserved_words(): void
    {
        $slugs = app(SlugService::class);

        $chinese = $slugs->make('中文标题');
        $this->assertStringStartsWith('post-', $chinese);

        $reserved = $slugs->make('admin');
        $this->assertSame('post-admin', $reserved);
    }

    public function test_default_category_is_attached_on_creation(): void
    {
        $admin = $this->admin();
        $category = Category::factory()->create(['is_default' => true, 'name' => '未分类']);

        $this->actingAs($admin)
            ->post(route('admin.articles.store'), [
                'title' => 'New draft',
                'excerpt' => '',
                'body_markdown' => 'Body',
            ])
            ->assertRedirect();

        $article = Article::query()->latest('id')->firstOrFail();
        $this->assertTrue($article->categories()->whereKey($category->id)->exists());
    }
}
