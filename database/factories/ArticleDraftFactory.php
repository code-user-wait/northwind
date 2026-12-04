<?php

namespace Database\Factories;

use App\Models\Article;
use App\Models\ArticleDraft;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ArticleDraft>
 */
class ArticleDraftFactory extends Factory
{
    public function definition(): array
    {
        return [
            'article_id' => Article::factory(),
            'title' => fake()->sentence(5),
            'excerpt' => fake()->optional()->sentence(),
            'body_markdown' => '## '.fake()->sentence(4)."\n\n".fake()->paragraph(),
            'revision' => 1,
            'published_revision' => null,
        ];
    }
}
