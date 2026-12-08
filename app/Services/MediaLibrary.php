<?php

namespace App\Services;

use App\Models\ArticleDraft;
use App\Models\ArticleVersion;
use App\Models\Media;
use App\Models\MediaUsage;
use Illuminate\Support\Facades\DB;

class MediaLibrary
{
    public function __construct(private readonly MediaStorage $storage) {}

    public function syncDraft(ArticleDraft $draft): void
    {
        $this->sync('draft', $draft->id, $draft->body_markdown, $draft->featured_media_id, false);
    }

    public function syncVersion(ArticleVersion $version, bool $public): void
    {
        $this->sync('version', $version->id, $version->body_markdown, $version->featured_media_id, $public);
    }

    private function sync(string $ownerType, int $ownerId, ?string $body, ?int $featuredId, bool $public): void
    {
        $uuids = [];

        if ($body) {
            preg_match_all('/!\[[^\]]*\]\(media:([0-9a-f-]{36})\)/i', $body, $matches);
            $uuids = array_values(array_unique($matches[1] ?? []));
        }

        $mediaByUuid = Media::query()
            ->whereIn('uuid', $uuids)
            ->get()
            ->keyBy('uuid');

        $featured = $featuredId ? Media::query()->find($featuredId) : null;

        DB::transaction(function () use ($ownerType, $ownerId, $mediaByUuid, $featured, $public) {
            MediaUsage::query()
                ->where('owner_type', $ownerType)
                ->where('owner_id', $ownerId)
                ->delete();

            $usages = [];

            foreach ($mediaByUuid as $media) {
                $usages[] = ['media' => $media, 'role' => 'inline'];
            }

            if ($featured) {
                $usages[] = ['media' => $featured, 'role' => 'featured'];
            }

            $seen = [];

            foreach ($usages as $usage) {
                $key = $usage['media']->id.'|'.$usage['role'];

                if (isset($seen[$key])) {
                    continue;
                }

                $seen[$key] = true;

                MediaUsage::create([
                    'media_id' => $usage['media']->id,
                    'owner_type' => $ownerType,
                    'owner_id' => $ownerId,
                    'role' => $usage['role'],
                ]);

                if ($public) {
                    $this->storage->ensurePublicDerivative($usage['media']);
                }
            }
        });
    }
}
