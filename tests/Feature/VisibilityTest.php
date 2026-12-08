<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\User;
use App\Services\ArticlePublisher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class VisibilityTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    private function publish(User $author, string $visibility, ?string $password = null): Article
    {
        $article = Article::factory()->create([
            'author_id' => $author->id,
            'slug' => 'visibility-'.str()->lower(str()->random(8)),
            'visibility' => $visibility,
            'access_password_hash' => $password ? Hash::make($password) : null,
        ]);

        $article->draft()->create([
            'title' => 'Visibility test',
            'body_markdown' => 'Secret body content.',
            'revision' => 1,
            'updated_by' => $author->id,
        ]);

        app(ArticlePublisher::class)->publish($article, 1, $author);

        return $article->fresh();
    }

    public function test_editor_saves_password_visibility_without_storing_plaintext(): void
    {
        $admin = $this->admin();

        $article = Article::factory()->create([
            'author_id' => $admin->id,
            'slug' => 'editor-password-test',
        ]);

        $article->draft()->create([
            'title' => 'Editor password test',
            'body_markdown' => 'Body.',
            'revision' => 1,
            'updated_by' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->patchJson(route('admin.articles.draft', $article), [
                'title' => 'Editor password test',
                'body_markdown' => 'Body.',
                'visibility' => 'password',
                'access_password' => 'secret123',
                'base_revision' => 1,
            ])
            ->assertOk();

        $article->refresh();

        $this->assertSame('password', $article->visibility);
        $this->assertNotSame('secret123', $article->access_password_hash);
        $this->assertTrue(Hash::check('secret123', $article->access_password_hash));
    }

    public function test_unlisted_articles_are_reachable_by_url_but_not_discovery(): void
    {
        $admin = $this->admin();
        $article = $this->publish($admin, 'unlisted');

        $this->get('/'.$article->canonical_path)
            ->assertOk()
            ->assertSee('Secret body content.')
            ->assertSee('noindex');

        $this->get('/')->assertDontSee('Visibility test');
        $this->get('/search?q=Visibility')->assertDontSee('Visibility test');
        $this->get('/feed')->assertDontSee('Visibility test');
        $this->get('/sitemap.xml')->assertDontSee($article->canonical_path);
    }

    public function test_password_article_hides_body_until_unlocked(): void
    {
        $admin = $this->admin();
        $article = $this->publish($admin, 'password', 'secret123');

        $this->get('/'.$article->canonical_path)
            ->assertOk()
            ->assertSee('这篇文章需要密码')
            ->assertDontSee('Secret body content.')
            ->assertSee('noindex');

        $this->post(route('article.unlock', $article), ['password' => 'wrong-password'])
            ->assertSessionHasErrors('password');

        $this->post(route('article.unlock', $article), ['password' => 'secret123'])
            ->assertRedirect();

        $this->get('/'.$article->canonical_path)
            ->assertOk()
            ->assertSee('Secret body content.');
    }

    public function test_private_article_is_only_visible_to_its_author(): void
    {
        $admin = $this->admin();
        $article = $this->publish($admin, 'private');

        $this->get('/'.$article->canonical_path)->assertNotFound();

        $this->actingAs($admin)
            ->get('/'.$article->canonical_path)
            ->assertOk()
            ->assertSee('Secret body content.');
    }

    public function test_non_public_articles_are_not_in_feeds_or_search(): void
    {
        $admin = $this->admin();
        $password = $this->publish($admin, 'password', 'secret123');
        $private = $this->publish($admin, 'private');

        $this->get('/feed')
            ->assertDontSee($password->publishedVersion->title)
            ->assertDontSee($private->publishedVersion->title);

        $this->get('/search?q=Secret')
            ->assertDontSee('Secret body content.');
    }
}
