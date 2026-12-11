<?php

namespace App\Services;

use App\Models\Article;
use App\Models\ArticleVersion;
use App\Models\PreviewToken;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * Issues and resolves revocable preview links.
 *
 * The plaintext token is returned exactly once, at issue time; only its hash
 * is persisted. Links are read-only, expire on their own, and can be revoked
 * at any point without touching the article or its versions.
 */
class PreviewTokens
{
    /**
     * Session bucket that lets the media route serve images referenced by the
     * content a visitor is allowed to preview. Keys are "draft:{id}" or
     * "version:{id}", values are unix expiries.
     */
    public const SESSION_KEY = 'preview_access';

    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @return array{token: string, model: PreviewToken}
     */
    public function issue(Article $article, ?ArticleVersion $version, User $actor, ?int $days = null): array
    {
        $plain = Str::random(48);
        $days = max(1, $days ?? (int) config('blog.preview_days', 7));

        $token = PreviewToken::create([
            'article_id' => $article->id,
            'version_id' => $version?->id,
            'token_hash' => PreviewToken::hash($plain),
            'expires_at' => now()->addDays($days),
            'created_by' => $actor->id,
        ]);

        $this->audit->log($actor, 'preview_token.created', $article, [
            'token_id' => $token->id,
            'version_id' => $version?->id,
            'expires_at' => $token->expires_at->toIso8601String(),
        ]);

        return ['token' => $plain, 'model' => $token];
    }

    /**
     * Resolve a plaintext token to a usable row, or null when the token is
     * unknown, expired, or revoked. Callers must not distinguish those cases.
     */
    public function resolve(string $plain): ?PreviewToken
    {
        if ($plain === '') {
            return null;
        }

        $token = PreviewToken::query()
            ->with(['article', 'version'])
            ->where('token_hash', PreviewToken::hash($plain))
            ->first();

        return $token?->isValid() ? $token : null;
    }

    public function revoke(PreviewToken $token, ?User $actor = null): void
    {
        if ($token->revoked_at !== null) {
            return;
        }

        $token->forceFill(['revoked_at' => now()])->save();

        $subject = $token->article ?? $token;

        $this->audit->log($actor, 'preview_token.revoked', $subject, [
            'token_id' => $token->id,
            'version_id' => $token->version_id,
        ]);
    }
}
