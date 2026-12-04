<?php

namespace App\Services;

use App\Models\Article;
use Illuminate\Support\Str;

class PathService
{
    public function canonicalFor(Article $article): string
    {
        return $this->defaultPath($article->slug);
    }

    public function defaultPath(string $slug): string
    {
        return 'posts/'.trim(Str::lower($slug), '/');
    }

    public function normalize(string $path): string
    {
        return trim(Str::lower($path), '/');
    }

    public function isCanonicalInput(string $path): bool
    {
        return $path === $this->normalize($path);
    }
}
