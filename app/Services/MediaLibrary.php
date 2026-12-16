<?php

namespace App\Services;

use App\Models\ArticleDraft;
use App\Models\ArticleVersion;
use App\Models\Media;
use App\Models\MediaUsage;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MediaLibrary
{
    public function __construct(private readonly MediaStorage $storage) {}

    public function syncDraft(ArticleDraft $draft): void
    {
        $this->sync($draft, false);
    }

    public function syncVersion(ArticleVersion $version, bool $public): void
    {
        $this->sync($version, $public);
    }

    private function sync(ArticleDraft|ArticleVersion $owner, bool $public): void
    {
        $ownerType = $owner instanceof ArticleDraft ? 'draft' : 'version';
        $ownerId = $owner->id;
        $featuredId = $owner->featured_media_id;

        preg_match_all('/!\[[^\]]*\]\(media:([0-9a-f-]{36})\)/i', (string) $owner->body_markdown, $matches);
        $uuids = array_unique(array_map('strtolower', $matches[1]));

        // The article owner's library also applies to restores and background publication.
        $library = Media::query();
        if ($uuids !== [] || $featuredId) {
            $author = $owner->article->author()->firstOrFail();
            if (! $author->isAdmin()) {
                $library->where('uploader_id', $author->id);
            }
        }

        $inlineMedia = (clone $library)->whereIn('uuid', $uuids)->get();
        $featured = $featuredId ? $library->find($featuredId) : null;

        if ($inlineMedia->count() !== count($uuids)) {
            throw ValidationException::withMessages(['body_markdown' => '正文中有无法使用的图片，请从媒体库重新选择。']);
        }

        if ($featuredId && ! $featured) {
            throw ValidationException::withMessages(['featured_media_id' => '封面图片不可用，请从媒体库重新选择。']);
        }

        DB::transaction(function () use ($ownerType, $ownerId, $inlineMedia, $featured, $public) {
            MediaUsage::query()
                ->where('owner_type', $ownerType)
                ->where('owner_id', $ownerId)
                ->delete();

            $usages = [];

            foreach ($inlineMedia as $media) {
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
