<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\ArticleVersion;
use App\Models\User;
use App\Services\ArticlePublisher;
use App\Services\MarkdownRenderer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class CodeHighlightTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    private function publishArticle(User $author, string $markdown): Article
    {
        $article = Article::factory()->create([
            'author_id' => $author->id,
            'slug' => 'post-'.Str::lower(Str::random(10)),
        ]);

        $article->draft()->create([
            'title' => 'Code post',
            'excerpt' => 'Code excerpt',
            'body_markdown' => $markdown,
            'revision' => 1,
            'updated_by' => $author->id,
        ]);

        app(ArticlePublisher::class)->publish($article, 1, $author);

        return $article->refresh();
    }

    public function test_fenced_code_with_a_language_is_highlighted(): void
    {
        $admin = $this->admin();
        $article = $this->publishArticle($admin, "```php\nreturn \$value;\n```");

        $this->assertStringContainsString('hljs-', (string) $article->publishedVersion->body_html);

        $this->get('/'.$article->canonical_path)
            ->assertOk()
            ->assertSee('hljs-keyword', false)
            ->assertSee('return')
            ->assertSee('$value');
    }

    public function test_code_content_is_escaped_not_executed(): void
    {
        $admin = $this->admin();
        $article = $this->publishArticle($admin, "```php\necho \"<script>alert(1)</script>\";\n```");

        $response = $this->get('/'.$article->canonical_path)->assertOk();

        $response->assertDontSee('<script>alert(1)</script>', false);
        $response->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }

    public function test_unknown_language_falls_back_to_plain_text(): void
    {
        $admin = $this->admin();
        $article = $this->publishArticle($admin, "```notalanguage\nx < y && z\n```");

        $html = (string) $article->publishedVersion->body_html;

        $this->assertStringNotContainsString('hljs-', $html);
        $this->assertStringContainsString('x &lt; y &amp;&amp; z', $html);

        $this->get('/'.$article->canonical_path)->assertOk()->assertSee('x &lt; y', false);
    }

    public function test_block_without_a_language_stays_plain(): void
    {
        $admin = $this->admin();
        $article = $this->publishArticle($admin, "```\nplain text\n```");

        $html = (string) $article->publishedVersion->body_html;

        $this->assertStringNotContainsString('hljs-', $html);
        $this->assertStringContainsString('plain text', $html);
    }

    public function test_rerender_command_refreshes_html_without_touching_content(): void
    {
        $admin = $this->admin();
        $article = Article::factory()->create(['author_id' => $admin->id]);

        $markdown = "```php\nreturn \$value;\n```";

        $version = ArticleVersion::create([
            'article_id' => $article->id,
            'version_no' => 1,
            'title' => 'Old title',
            'excerpt' => 'Old excerpt',
            'note' => '旧说明',
            'body_markdown' => $markdown,
            'body_html' => '<pre><code>stale</code></pre>',
            'renderer_version' => 'legacy-0',
            'created_by' => $admin->id,
            'created_at' => now(),
        ]);

        $this->artisan('blog:rerender-versions')->assertSuccessful();

        $version->refresh();

        $this->assertStringContainsString('hljs-', $version->body_html);
        $this->assertStringNotContainsString('stale', $version->body_html);
        $this->assertSame(MarkdownRenderer::VERSION, $version->renderer_version);
        $this->assertSame($markdown, $version->body_markdown);
        $this->assertSame('Old title', $version->title);
        $this->assertSame('旧说明', $version->note);
    }

    public function test_rerender_dry_run_reports_but_writes_nothing(): void
    {
        $admin = $this->admin();
        $article = Article::factory()->create(['author_id' => $admin->id]);

        $version = ArticleVersion::create([
            'article_id' => $article->id,
            'version_no' => 1,
            'title' => 'T',
            'excerpt' => '',
            'body_markdown' => "```php\nreturn 1;\n```",
            'body_html' => '<pre><code>stale</code></pre>',
            'renderer_version' => 'legacy-0',
            'created_by' => $admin->id,
            'created_at' => now(),
        ]);

        $this->artisan('blog:rerender-versions', ['--dry-run' => true])->assertSuccessful();

        $version->refresh();

        $this->assertSame('<pre><code>stale</code></pre>', $version->body_html);
        $this->assertSame('legacy-0', $version->renderer_version);
    }
}
