<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ScheduledPublishTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    private function makeArticle(User $author): Article
    {
        $article = Article::factory()->create([
            'author_id' => $author->id,
            'slug' => 'post-'.Str::lower(Str::random(10)),
        ]);

        $article->draft()->create([
            'title' => 'Scheduled title',
            'excerpt' => 'Scheduled excerpt',
            'body_markdown' => 'Scheduled body.',
            'revision' => 1,
            'updated_by' => $author->id,
        ]);

        return $article;
    }

    private function scheduleAt(Article $article, User $admin, CarbonImmutable $publishAt): void
    {
        $this->actingAs($admin)
            ->post(route('admin.articles.schedule', $article), [
                'base_revision' => 1,
                'publish_at' => $publishAt->format('Y-m-d\TH:i'),
            ])
            ->assertRedirect();
    }

    /**
     * The form submits a wall-clock time in the site timezone while the column
     * stores UTC. Reading it back in the site timezone must return the value
     * the author typed, not one shifted by the offset.
     */
    public function test_scheduled_time_round_trips_in_the_site_timezone(): void
    {
        $admin = $this->admin();
        $article = $this->makeArticle($admin);

        $publishAt = CarbonImmutable::now(config('blog.timezone'))->addMinutes(30);

        $this->scheduleAt($article, $admin, $publishAt);

        $article->refresh();

        $this->assertSame(
            $publishAt->format('Y-m-d H:i'),
            $article->scheduled_publish_at->timezone(config('blog.timezone'))->format('Y-m-d H:i'),
        );
    }

    public function test_article_is_not_published_before_its_scheduled_time(): void
    {
        $admin = $this->admin();
        $article = $this->makeArticle($admin);

        $this->scheduleAt($article, $admin, CarbonImmutable::now(config('blog.timezone'))->addMinutes(30));

        $this->artisan('blog:publish-scheduled')->assertSuccessful();

        $article->refresh();

        $this->assertFalse($article->is_public);
        $this->assertNull($article->published_version_id);
        $this->assertNotNull($article->scheduled_version_id);
    }

    public function test_article_is_published_once_its_scheduled_time_passes(): void
    {
        $admin = $this->admin();
        $article = $this->makeArticle($admin);

        $this->scheduleAt($article, $admin, CarbonImmutable::now(config('blog.timezone'))->addMinutes(5));

        $this->travel(6)->minutes();

        $this->artisan('blog:publish-scheduled')->assertSuccessful();

        $article->refresh();

        $this->assertTrue($article->is_public);
        $this->assertNotNull($article->published_version_id);
        $this->assertNull($article->scheduled_version_id);

        $this->get('/'.$article->canonical_path)
            ->assertOk()
            ->assertSee('Scheduled title');
    }
}
