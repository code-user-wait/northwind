<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\ArticleVersion;
use App\Models\User;
use App\Services\ArticlePublisher;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ArticleUpdateNoteTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    private function makeArticle(User $author, string $body = 'First body.'): Article
    {
        $article = Article::factory()->create([
            'author_id' => $author->id,
            'slug' => 'post-'.Str::lower(Str::random(10)),
        ]);

        $article->draft()->create([
            'title' => 'Noted title',
            'excerpt' => 'Noted excerpt',
            'body_markdown' => $body,
            'revision' => 1,
            'updated_by' => $author->id,
        ]);

        return $article;
    }

    public function test_publishing_stores_the_note_and_shows_it_to_readers(): void
    {
        $admin = $this->admin();
        $article = $this->makeArticle($admin);

        $this->actingAs($admin)
            ->post(route('admin.articles.publish', $article), [
                'base_revision' => 1,
                'note' => '补了第三节的代码示例',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('article_versions', [
            'article_id' => $article->id,
            'note' => '补了第三节的代码示例',
        ]);

        $article->refresh();

        $this->get('/'.$article->canonical_path)
            ->assertOk()
            ->assertSee('首次发布')
            ->assertSee('最近更新')
            ->assertSee('补了第三节的代码示例');
    }

    public function test_publishing_without_a_note_shows_no_update_block(): void
    {
        $admin = $this->admin();
        $article = $this->makeArticle($admin);

        $this->actingAs($admin)
            ->post(route('admin.articles.publish', $article), ['base_revision' => 1])
            ->assertRedirect();

        $this->assertDatabaseHas('article_versions', [
            'article_id' => $article->id,
            'note' => null,
        ]);

        $this->get('/'.$article->fresh()->canonical_path)
            ->assertOk()
            ->assertSee('首次发布')
            ->assertDontSee('最近更新');
    }

    public function test_republishing_keeps_the_first_publish_date_and_adds_an_update(): void
    {
        $admin = $this->admin();
        $article = $this->makeArticle($admin, 'Original body.');

        app(ArticlePublisher::class)->publish($article, 1, $admin, '第一次发布');

        $firstPublishedAt = $article->fresh()->first_published_at;

        $article->refresh();
        $article->draft()->update(['body_markdown' => 'Revised body.', 'revision' => 2]);

        $this->travel(2)->days();

        $this->actingAs($admin)
            ->post(route('admin.articles.publish', $article->fresh()), [
                'base_revision' => 2,
                'note' => '重写了开头',
            ])
            ->assertRedirect();

        $article->refresh();

        $this->assertTrue($article->first_published_at->equalTo($firstPublishedAt));
        $this->assertNotSame(
            $article->first_published_at->toDateString(),
            $article->published_at->toDateString(),
        );

        $this->get('/'.$article->canonical_path)
            ->assertOk()
            ->assertSee('首次发布')
            ->assertSee('最后更新')
            ->assertSee('重写了开头')
            ->assertSee('全部更新记录（2 次）');
    }

    public function test_note_is_escaped_on_the_public_page(): void
    {
        $admin = $this->admin();
        $article = $this->makeArticle($admin);

        app(ArticlePublisher::class)->publish($article, 1, $admin, '<script>alert(1)</script>');

        $response = $this->get('/'.$article->fresh()->canonical_path)->assertOk();

        $response->assertDontSee('<script>alert(1)</script>', false);
        $response->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }

    public function test_note_longer_than_the_limit_is_rejected(): void
    {
        $admin = $this->admin();
        $article = $this->makeArticle($admin);

        $this->actingAs($admin)
            ->post(route('admin.articles.publish', $article), [
                'base_revision' => 1,
                'note' => str_repeat('长', 201),
            ])
            ->assertSessionHasErrors('note');

        $this->assertSame(0, ArticleVersion::query()->count());
    }

    public function test_version_list_shows_the_note(): void
    {
        $admin = $this->admin();
        $article = $this->makeArticle($admin);

        app(ArticlePublisher::class)->publish($article, 1, $admin, '首版说明');

        $this->actingAs($admin)
            ->get(route('admin.articles.versions', $article))
            ->assertOk()
            ->assertSee('更新说明')
            ->assertSee('首版说明');
    }

    public function test_scheduled_publish_carries_the_note_when_it_fires(): void
    {
        $admin = $this->admin();
        $article = $this->makeArticle($admin);

        $publishAt = CarbonImmutable::now(config('blog.timezone'))->addMinutes(5);

        $this->actingAs($admin)
            ->post(route('admin.articles.schedule', $article), [
                'base_revision' => 1,
                'publish_at' => $publishAt->format('Y-m-d\TH:i'),
                'note' => '预约发布时写的说明',
            ])
            ->assertRedirect();

        $article->refresh();
        $this->assertNotNull($article->scheduled_version_id);
        $this->assertSame('预约发布时写的说明', $article->scheduledVersion->note);

        $this->travel(6)->minutes();

        $this->artisan('blog:publish-scheduled')->assertSuccessful();

        $this->get('/'.$article->fresh()->canonical_path)
            ->assertOk()
            ->assertSee('预约发布时写的说明');
    }
}
