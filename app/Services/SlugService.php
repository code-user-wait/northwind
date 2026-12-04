<?php

namespace App\Services;

use App\Models\Article;
use Illuminate\Support\Str;

class SlugService
{
    /**
     * First path segments that must never be used by an article.
     */
    public const RESERVED = [
        'admin', 'login', 'logout', 'preview', 'media', 'category', 'tag',
        'series', 'search', 'feed', 'sitemap', 'sitemap.xml', 'robots.txt',
        'favicon.ico', 'up', 'api', 'storage', 'assets', 'build', 'posts',
    ];

    public function make(string $title, ?int $ignoreArticleId = null): string
    {
        $base = trim((string) Str::slug($title), '-');
        $base = preg_replace('/-+/', '-', $base) ?: '';

        if ($base === '') {
            $base = 'post-'.Str::lower((string) Str::ulid());
        }

        if (in_array($base, self::RESERVED, true)) {
            $base = 'post-'.$base;
        }

        $base = Str::limit($base, 170, '');

        $slug = $base;
        $suffix = 2;

        while ($this->exists($slug, $ignoreArticleId)) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }

    public function isReserved(string $slug): bool
    {
        return in_array(Str::lower($slug), self::RESERVED, true);
    }

    private function exists(string $slug, ?int $ignoreArticleId): bool
    {
        return Article::withTrashed()
            ->where('slug', $slug)
            ->when($ignoreArticleId, fn ($query) => $query->where('id', '!=', $ignoreArticleId))
            ->exists();
    }
}
