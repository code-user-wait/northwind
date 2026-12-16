<?php

namespace App\Services;

use App\Exceptions\StaleDraftException;
use App\Models\ArticleDraft;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DraftWriter
{
    public function __construct(private readonly MediaLibrary $media) {}

    public function save(ArticleDraft $draft, int $baseRevision, array $data, User $user): int
    {
        DB::transaction(function () use ($draft, $baseRevision, $data, $user) {
            $updated = ArticleDraft::query()
                ->whereKey($draft->id)
                ->where('revision', $baseRevision)
                ->update([
                    'title' => trim((string) ($data['title'] ?? '')),
                    'excerpt' => $this->nullableString($data['excerpt'] ?? null),
                    'cover_image' => $this->nullableString($data['cover_image'] ?? null),
                    'featured_media_id' => ($data['featured_media_id'] ?? null) ?: null,
                    'body_markdown' => (string) ($data['body_markdown'] ?? ''),
                    'revision' => DB::raw('revision + 1'),
                    'updated_by' => $user->id,
                    'updated_at' => now(),
                ]);

            if ($updated === 0) {
                throw new StaleDraftException($draft->fresh());
            }

            $this->media->syncDraft($draft->refresh());
        });

        return $baseRevision + 1;
    }

    public function saveIfChanged(ArticleDraft $draft, int $baseRevision, array $data, User $user): int
    {
        $title = trim((string) ($data['title'] ?? ''));
        $excerpt = $this->nullableString($data['excerpt'] ?? null);
        $cover = $this->nullableString($data['cover_image'] ?? null);
        $featuredMediaId = ($data['featured_media_id'] ?? null) ?: null;
        $body = (string) ($data['body_markdown'] ?? '');

        if (
            $title === trim((string) $draft->title)
            && $excerpt === $this->nullableString($draft->excerpt)
            && $cover === $this->nullableString($draft->cover_image)
            && (int) $featuredMediaId === (int) $draft->featured_media_id
            && $body === (string) $draft->body_markdown
        ) {
            return $draft->revision;
        }

        return $this->save($draft, $baseRevision, $data, $user);
    }

    private function nullableString(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
