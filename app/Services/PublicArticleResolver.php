<?php

namespace App\Services;

use App\Models\Article;

class PublicArticleResolver
{
    public function __construct(private readonly PathService $paths) {}

    public function find(string $path): ?Article
    {
        $normalized = $this->paths->normalize($path);

        if ($normalized === '') {
            return null;
        }

        return Article::query()
            ->accessiblePublished()
            ->with(['publishedVersion', 'author'])
            ->where('canonical_path', $normalized)
            ->first();
    }
}
