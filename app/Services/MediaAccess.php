<?php

namespace App\Services;

use App\Models\Article;
use App\Models\ArticleDraft;
use App\Models\ArticleVersion;
use App\Models\Media;
use App\Models\MediaUsage;

class MediaAccess
{
    public function __construct(private readonly ArticleAccess $articleAccess) {}

    public function usedByPublicArticle(Media $media): bool
    {
        $versionIds = $this->versionIds($media);

        if ($versionIds === []) {
            return false;
        }

        return ArticleVersion::query()
            ->whereIn('id', $versionIds)
            ->whereHas('article', fn ($query) => $query
                ->where('is_public', true)
                ->whereIn('visibility', ['public', 'unlisted'])
                ->whereNull('deleted_at'))
            ->exists();
    }

    public function usedByAuthor(Media $media, int $userId): bool
    {
        $versionIds = $this->versionIds($media);
        $draftIds = MediaUsage::query()
            ->where('media_id', $media->id)
            ->where('owner_type', 'draft')
            ->pluck('owner_id')
            ->all();

        if ($versionIds !== [] && ArticleVersion::query()
            ->whereIn('id', $versionIds)
            ->whereHas('article', fn ($query) => $query->where('author_id', $userId))
            ->exists()) {
            return true;
        }

        return $draftIds !== [] && ArticleDraft::query()
            ->whereIn('id', $draftIds)
            ->whereHas('article', fn ($query) => $query->where('author_id', $userId))
            ->exists();
    }

    /**
     * A visitor holding a valid preview link may see the images referenced by
     * the exact draft or version that link points at - nothing else.
     */
    public function visibleThroughPreviewSession(Media $media): bool
    {
        $grants = session(PreviewTokens::SESSION_KEY, []);

        if (! is_array($grants) || $grants === []) {
            return false;
        }

        $now = now()->timestamp;
        $owners = [];

        foreach ($grants as $owner => $expiresAt) {
            if (! is_string($owner) || ! is_numeric($expiresAt) || (int) $expiresAt < $now) {
                continue;
            }

            [$type, $id] = array_pad(explode(':', $owner, 2), 2, null);

            if (! in_array($type, ['draft', 'version'], true) || ! is_numeric($id)) {
                continue;
            }

            $owners[] = [$type, (int) $id];
        }

        if ($owners === []) {
            return false;
        }

        return MediaUsage::query()
            ->where('media_id', $media->id)
            ->where(function ($query) use ($owners) {
                foreach ($owners as [$type, $id]) {
                    $query->orWhere(
                        fn ($inner) => $inner->where('owner_type', $type)->where('owner_id', $id)
                    );
                }
            })
            ->exists();
    }

    public function unlockedForPasswordArticle(Media $media): bool
    {
        $versionIds = $this->versionIds($media);

        if ($versionIds === []) {
            return false;
        }

        $articles = Article::query()
            ->whereIn('published_version_id', $versionIds)
            ->where('visibility', 'password')
            ->where('is_public', true)
            ->get();

        foreach ($articles as $article) {
            if ($this->articleAccess->isUnlocked($article)) {
                return true;
            }
        }

        return false;
    }

    private function versionIds(Media $media): array
    {
        return MediaUsage::query()
            ->where('media_id', $media->id)
            ->where('owner_type', 'version')
            ->pluck('owner_id')
            ->all();
    }
}
