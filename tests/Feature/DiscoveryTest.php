<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Series;
use App\Models\Tag;
use App\Models\User;
use App\Services\ArticlePublisher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DiscoveryTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    private function publishArticle(
        User $author,
        string $title,
        string $body,
        ?Category $category = null,
        ?Series $series = null,
        ?int $position = null,
    ): Article {
        $article = Article::factory()->create([
            'author_id' => $author->id,
            'slug' => 'post-'.str()->lower(str()->random(10)),
        ]);

        $article->draft()->create([
            'title' => $title,
            'excerpt' => '摘要',
            'body_markdown' => $body,
            'revision' => 1,
            'updated_by' => $author->id,
        ]);

        if ($category) {
            $article->categories()->attach($category->id, ['is_primary' => true]);
        }

        if ($series) {
            $article->forceFill([
                'series_id' => $series->id,
                'series_position' => $position,
            ])->save();
        }

        app(ArticlePublisher::class)->publish($article, 1, $author);

        return $article->fresh();
    }

    public function test_category_and_tag_archives_only_include_public_articles(): void
    {
        $admin = $this->admin();
        $category = Category::factory()->create(['name' => '技术']);
        $tag = Tag::create(['name' => 'Laravel', 'slug' => 'laravel']);

        $published = $this->publishArticle($admin, 'Public article', 'Public body', $category);
        $published->tags()->attach($tag);

        $draft = Article::factory()->create(['author_id' => $admin->id, 'slug' => 'draft-article']);
        $draft->draft()->create([
            'title' => 'Draft article',
            'body_markdown' => 'Draft body',
            'revision' => 1,
        ]);
        $draft->categories()->attach($category->id, ['is_primary' => true]);
        $draft->tags()->attach($tag);

        $this->get(route('category.show', $category))
            ->assertOk()
            ->assertSee('Public article')
            ->assertDontSee('Draft article');

        $this->get(route('tag.show', $tag))
            ->assertOk()
            ->assertSee('Public article')
            ->assertDontSee('Draft article');
    }

    public function test_search_only_returns_the_published_version(): void
    {
        $admin = $this->admin();
        $this->publishArticle($admin, 'PublicSecret', 'UniqueSearchTerm in a public body.');

        $draft = Article::factory()->create(['author_id' => $admin->id, 'slug' => 'secret-draft']);
        $draft->draft()->create([
            'title' => 'DraftSecret',
            'body_markdown' => 'UniqueSearchTerm in a draft body.',
            'revision' => 1,
        ]);

        $this->get('/search?q=UniqueSearchTerm')
            ->assertOk()
            ->assertSee('PublicSecret')
            ->assertDontSee('DraftSecret');
    }

    public function test_series_page_keeps_reading_order_and_article_navigation(): void
    {
        $admin = $this->admin();
        $series = Series::create(['name' => '专栏', 'slug' => 'series', 'position' => 1]);

        $first = $this->publishArticle($admin, 'Part one', 'Body one', null, $series, 1);
        $second = $this->publishArticle($admin, 'Part two', 'Body two', null, $series, 2);

        $this->get(route('series.show', $series))
            ->assertOk()
            ->assertSee('Part one')
            ->assertSee('Part two');

        $this->get('/'.$first->canonical_path)
            ->assertOk()
            ->assertSee('Part two');
    }

    public function test_comments_start_pending_and_appear_after_approval(): void
    {
        $admin = $this->admin();
        $article = $this->publishArticle($admin, 'Commented article', 'Body.');

        $this->post(route('comments.store', $article), [
            'author_name' => 'Reader',
            'author_email' => 'reader@example.com',
            'body' => 'A thoughtful comment.',
        ])->assertRedirect();

        $comment = Comment::query()->firstOrFail();
        $this->assertSame('pending', $comment->status);

        $this->get('/'.$article->canonical_path)
            ->assertOk()
            ->assertDontSee('A thoughtful comment.');

        $this->actingAs($admin)
            ->post(route('admin.comments.approve', $comment))
            ->assertRedirect();

        $this->get('/'.$article->canonical_path)
            ->assertOk()
            ->assertSee('A thoughtful comment.');
    }

    public function test_comments_can_be_closed_without_wiping_taxonomy(): void
    {
        $admin = $this->admin();
        $category = Category::factory()->create();
        $article = $this->publishArticle($admin, 'Comment toggle', 'Body.', $category);

        $this->actingAs($admin)
            ->patchJson(route('admin.articles.draft', $article), [
                'title' => 'Comment toggle',
                'excerpt' => '摘要',
                'body_markdown' => 'Body.',
                'comments_enabled' => false,
                'base_revision' => 1,
            ])
            ->assertOk();

        $article->refresh();

        $this->assertFalse($article->comments_enabled);
        $this->assertTrue($article->categories()->whereKey($category->id)->exists());

        $this->get('/'.$article->canonical_path)
            ->assertOk()
            ->assertDontSee('写下你的想法');
    }

    public function test_feed_and_sitemap_only_include_public_articles(): void
    {
        $admin = $this->admin();
        $published = $this->publishArticle($admin, 'Public feed item', 'Body.');

        $draft = Article::factory()->create(['author_id' => $admin->id, 'slug' => 'draft-feed-item']);
        $draft->draft()->create([
            'title' => 'Draft feed item',
            'body_markdown' => 'Body.',
            'revision' => 1,
        ]);

        $this->get('/feed')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/rss+xml; charset=UTF-8')
            ->assertSee('Public feed item')
            ->assertDontSee('Draft feed item');

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee($published->canonical_path)
            ->assertDontSee($draft->slug);
    }
}
