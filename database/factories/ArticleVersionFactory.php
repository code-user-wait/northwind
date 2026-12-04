<?php

namespace Database\Factories;

use App\Models\Article;
use App\Models\ArticleVersion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ArticleVersion>
 */
class ArticleVersionFactory extends Factory
{
    public function definition(): array
    {
        $markdown = '## '.fake()->sentence(4)."\n\n".fake()->paragraph();

        return [
            'article_id' => Article::factory(),
            'version_no' => 1,
            'title' => fake()->sentence(5),
            'excerpt' => fake()->optional()->sentence(),
            'body_markdown' => $markdown,
            'body_html' => '<p>'.e($markdown).'</p>',
            'renderer_version' => 'test',
            'created_at' => now(),
        ];
    }
}
