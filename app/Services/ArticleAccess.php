<?php

namespace App\Services;

use App\Models\Article;
use Illuminate\Support\Facades\Hash;

class ArticleAccess
{
    private const TTL_MINUTES = 30;

    public function isUnlocked(Article $article): bool
    {
        if ($article->visibility !== 'password' || ! $article->access_password_hash) {
            return false;
        }

        $payload = session($this->key($article));

        if (! is_array($payload) || ($payload['expires_at'] ?? 0) < now()->timestamp) {
            session()->forget($this->key($article));

            return false;
        }

        if (($payload['fingerprint'] ?? null) !== $this->fingerprint($article)) {
            session()->forget($this->key($article));

            return false;
        }

        return true;
    }

    public function unlock(Article $article, string $password): bool
    {
        if (! $article->access_password_hash || ! Hash::check($password, $article->access_password_hash)) {
            return false;
        }

        session([$this->key($article) => [
            'expires_at' => now()->addMinutes(self::TTL_MINUTES)->timestamp,
            'fingerprint' => $this->fingerprint($article),
        ]]);

        return true;
    }

    public function forget(Article $article): void
    {
        session()->forget($this->key($article));
    }

    public function key(Article $article): string
    {
        return 'article_unlocked.'.$article->id;
    }

    public function fingerprint(Article $article): string
    {
        return substr(hash('sha256', (string) $article->access_password_hash), 0, 20);
    }
}
