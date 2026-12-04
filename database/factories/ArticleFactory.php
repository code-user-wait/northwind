<?php

namespace Database\Factories;

use App\Models\Article;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Article>
 */
class ArticleFactory extends Factory
{
    public function definition(): array
    {
        return [
            'author_id' => User::factory(),
            'slug' => 'post-'.Str::lower(Str::random(10)),
            'canonical_path' => null,
            'published_version_id' => null,
            'scheduled_version_id' => null,
            'scheduled_publish_at' => null,
            'is_public' => false,
            'published_at' => null,
            'first_published_at' => null,
            'version_counter' => 0,
            'comments_enabled' => true,
        ];
    }
}
