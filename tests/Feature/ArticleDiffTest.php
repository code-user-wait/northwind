<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\User;
use App\Services\ArticlePublisher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ArticleDiffTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    private function makeArticle(User $author, string $body = 'line one'): Article
    {
        $article = Article::factory()->create([
            'author_id' => $author->id,
            'slug' => 'post-'.Str::lower(Str::random(10)),
        ]);

        $article->draft()->create([
            'title' => 'Diff title',
            'excerpt' => 'Diff excerpt',
            'body_markdown' => $body,
            'revision' => 1,
            'updated_by' => $author->id,
        ]);

        return $article;
    }

    public function test_draft_against_published_highlights_the_change(): void
    {
        $admin = $this->admin();
        $article = $this->makeArticle($admin, "line one\nline two\nline three");

        app(ArticlePublisher::class)->publish($article, 1, $admin);

        $article->refresh();
        $article->draft()->update([
            'body_markdown' => "line one\nline 2 changed\nline three",
            'revision' => 2,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.articles.compare', $article))
            ->assertOk()
            ->assertSee('工作草稿 · 修订 2')
            ->assertSee('线上版本 v1')
            ->assertSee('diff-row--change', false)
            ->assertSee('<del>', false)
            ->assertSee('<ins>', false)
            ->assertSee('+1 行')
            ->assertSee('−1 行');
    }

    public function test_identical_sides_show_no_differences(): void
    {
        $admin = $this->admin();
        $article = $this->makeArticle($admin, 'unchanged body');

        app(ArticlePublisher::class)->publish($article, 1, $admin);

        $this->actingAs($admin)
            ->get(route('admin.articles.compare', $article))
            ->assertOk()
            ->assertSee('两侧正文一致')
            ->assertDontSee('diff-row--change', false);
    }

    public function test_two_versions_can_be_compared(): void
    {
        $admin = $this->admin();
        $article = $this->makeArticle($admin, 'first body');

        app(ArticlePublisher::class)->publish($article, 1, $admin);

        $article->refresh();
        $article->draft()->update(['body_markdown' => 'second body', 'revision' => 2]);

        app(ArticlePublisher::class)->publish($article->fresh(), 2, $admin);

        $article->refresh();
        $versions = $article->versions()->orderBy('version_no')->get();

        $this->actingAs($admin)
            ->get(route('admin.articles.compare', [
                $article,
                'from' => $versions[0]->id,
                'to' => $versions[1]->id,
            ]))
            ->assertOk()
            ->assertSee('历史版本 v1')
            ->assertSee('历史版本 v2')
            ->assertSee('diff-row--change', false)
            ->assertSee('<del>first</del>', false)
            ->assertSee('<ins>second</ins>', false);
    }

    public function test_unpublished_article_is_compared_against_an_empty_side(): void
    {
        $admin = $this->admin();
        $article = $this->makeArticle($admin, 'never published');

        $this->actingAs($admin)
            ->get(route('admin.articles.compare', $article))
            ->assertOk()
            ->assertSee('线上版本（尚未发布）')
            ->assertSee('diff-row--add', false)
            ->assertSee('+1 行');
    }

    public function test_html_in_the_body_is_escaped_in_the_diff(): void
    {
        $admin = $this->admin();
        $article = $this->makeArticle($admin, 'safe body');

        app(ArticlePublisher::class)->publish($article, 1, $admin);

        $article->refresh();
        $article->draft()->update([
            'body_markdown' => '<script>alert(1)</script>',
            'revision' => 2,
        ]);

        $response = $this->actingAs($admin)
            ->get(route('admin.articles.compare', $article))
            ->assertOk();

        $response->assertDontSee('<script>alert(1)</script>', false);
        $response->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }

    public function test_chinese_edits_highlight_only_the_changed_characters(): void
    {
        $admin = $this->admin();
        $article = $this->makeArticle($admin, '今天天气很好。');

        app(ArticlePublisher::class)->publish($article, 1, $admin);

        $article->refresh();
        $article->draft()->update(['body_markdown' => '今天天气很好！', 'revision' => 2]);

        $this->actingAs($admin)
            ->get(route('admin.articles.compare', $article))
            ->assertOk()
            ->assertSee('今天天气很好')
            ->assertSee('<del>。</del>', false)
            ->assertSee('<ins>！</ins>', false);
    }

    public function test_title_changes_are_listed_separately(): void
    {
        $admin = $this->admin();
        $article = $this->makeArticle($admin, 'body');

        app(ArticlePublisher::class)->publish($article, 1, $admin);

        $article->refresh();
        $article->draft()->update(['title' => 'Renamed title', 'revision' => 2]);

        $this->actingAs($admin)
            ->get(route('admin.articles.compare', $article))
            ->assertOk()
            ->assertSee('标题与摘要')
            ->assertSee('<del>Diff title</del>', false)
            ->assertSee('<ins>Renamed title</ins>', false);
    }

    public function test_author_cannot_compare_someone_elses_article(): void
    {
        $admin = $this->admin();
        $article = $this->makeArticle($admin);

        $otherAuthor = User::factory()->create();

        $this->actingAs($otherAuthor)
            ->get(route('admin.articles.compare', $article))
            ->assertNotFound();
    }

    public function test_unknown_side_returns_404(): void
    {
        $admin = $this->admin();
        $article = $this->makeArticle($admin);

        $this->actingAs($admin)
            ->get(route('admin.articles.compare', [$article, 'from' => 'bogus']))
            ->assertNotFound();
    }

    public function test_version_from_another_article_is_not_reachable(): void
    {
        $admin = $this->admin();
        $first = $this->makeArticle($admin, 'first');
        $second = $this->makeArticle($admin, 'second');

        app(ArticlePublisher::class)->publish($second, 1, $admin);

        $foreignVersion = $second->fresh()->publishedVersion;

        $this->actingAs($admin)
            ->get(route('admin.articles.compare', [$first, 'from' => $foreignVersion->id]))
            ->assertNotFound();
    }
}
