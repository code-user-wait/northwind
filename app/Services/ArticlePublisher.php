<?php

namespace App\Services;

use App\Exceptions\StaleDraftException;
use App\Models\Article;
use App\Models\ArticleDraft;
use App\Models\ArticleVersion;
use App\Models\MediaUsage;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ArticlePublisher
{
    public function __construct(
        private readonly MarkdownRenderer $renderer,
        private readonly PathService $paths,
        private readonly AuditLogger $audit,
        private readonly MediaLibrary $media,
    ) {}

    public function publish(Article $article, int $baseRevision, User $actor, ?string $note = null): ArticleVersion
    {
        return DB::transaction(function () use ($article, $baseRevision, $actor, $note) {
            $locked = Article::query()->whereKey($article->getKey())->lockForUpdate()->firstOrFail();
            $draft = ArticleDraft::query()->where('article_id', $locked->id)->lockForUpdate()->firstOrFail();

            if ($draft->revision !== $baseRevision) {
                throw new StaleDraftException($draft);
            }

            $title = trim($draft->title);
            $body = trim($draft->body_markdown);

            if ($title === '' || $body === '') {
                throw ValidationException::withMessages([
                    'title' => '发布前需要填写标题和正文。',
                ]);
            }

            $isIdempotent = $locked->isPublished()
                && $locked->published_version_id !== null
                && $locked->scheduled_version_id === null
                && $draft->published_revision === $draft->revision;

            if ($isIdempotent) {
                return $locked->publishedVersion()->firstOrFail();
            }

            // Publishing now supersedes whatever was queued.
            $this->discardScheduled($locked);

            $versionNo = $locked->version_counter + 1;
            $html = $this->renderer->render($body);

            $version = ArticleVersion::create([
                'article_id' => $locked->id,
                'version_no' => $versionNo,
                'title' => $title,
                'excerpt' => $this->excerpt($draft->excerpt, $html),
                'note' => $this->note($note),
                'cover_image' => $draft->cover_image,
                'featured_media_id' => $draft->featured_media_id,
                'body_markdown' => $body,
                'body_html' => $html,
                'renderer_version' => $this->renderer->version(),
                'created_by' => $actor->id,
                'created_at' => now(),
            ]);

            $this->media->syncVersion(
                $version,
                in_array($locked->visibility ?? 'public', ['public', 'unlisted'], true),
            );

            $publishedAt = now();

            $locked->forceFill([
                'published_version_id' => $version->id,
                'is_public' => true,
                'published_at' => $publishedAt,
                'first_published_at' => $locked->first_published_at ?? $publishedAt,
                'canonical_path' => $this->paths->canonicalFor($locked),
                'version_counter' => $versionNo,
            ])->save();

            $draft->forceFill(['published_revision' => $draft->revision])->save();

            $this->audit->log($actor, 'article.published', $locked, [
                'version_id' => $version->id,
                'version_no' => $versionNo,
            ]);

            return $version->fresh();
        });
    }

    /**
     * Snapshot the current draft and hold it back until $publishAt.
     *
     * The snapshot is rendered immediately so later draft edits cannot leak
     * into the scheduled release, but its media stays private until it fires.
     */
    public function schedule(Article $article, int $baseRevision, CarbonImmutable $publishAt, User $actor, ?string $note = null): ArticleVersion
    {
        return DB::transaction(function () use ($article, $baseRevision, $publishAt, $actor, $note) {
            $locked = Article::query()->whereKey($article->getKey())->lockForUpdate()->firstOrFail();
            $draft = ArticleDraft::query()->where('article_id', $locked->id)->lockForUpdate()->firstOrFail();

            if ($draft->revision !== $baseRevision) {
                throw new StaleDraftException($draft);
            }

            $title = trim($draft->title);
            $body = trim($draft->body_markdown);

            if ($title === '' || $body === '') {
                throw ValidationException::withMessages([
                    'title' => '预约发布前需要填写标题和正文。',
                ]);
            }

            $this->discardScheduled($locked);

            $versionNo = $locked->version_counter + 1;
            $html = $this->renderer->render($body);

            $version = ArticleVersion::create([
                'article_id' => $locked->id,
                'version_no' => $versionNo,
                'title' => $title,
                'excerpt' => $this->excerpt($draft->excerpt, $html),
                'note' => $this->note($note),
                'cover_image' => $draft->cover_image,
                'featured_media_id' => $draft->featured_media_id,
                'body_markdown' => $body,
                'body_html' => $html,
                'renderer_version' => $this->renderer->version(),
                'created_by' => $actor->id,
                'created_at' => now(),
            ]);

            // Recorded as a usage, but not promoted: nothing is public yet.
            $this->media->syncVersion($version, false);

            $locked->forceFill([
                'scheduled_version_id' => $version->id,
                'scheduled_publish_at' => $publishAt,
                'scheduled_revision' => $draft->revision,
                'version_counter' => $versionNo,
            ])->save();

            $this->audit->log($actor, 'article.scheduled', $locked, [
                'version_id' => $version->id,
                'version_no' => $versionNo,
                'publish_at' => $publishAt->toIso8601String(),
            ]);

            return $version->fresh();
        });
    }

    /**
     * Promote a due scheduled snapshot. Returns null when nothing is due.
     */
    public function publishScheduled(Article $article): ?ArticleVersion
    {
        return DB::transaction(function () use ($article) {
            $locked = Article::query()->whereKey($article->getKey())->lockForUpdate()->firstOrFail();

            if (! $locked->scheduled_version_id || ! $locked->scheduled_publish_at) {
                return null;
            }

            if ($locked->scheduled_publish_at->isFuture()) {
                return null;
            }

            $version = ArticleVersion::query()->whereKey($locked->scheduled_version_id)->first();

            if (! $version) {
                $this->discardScheduled($locked);

                return null;
            }

            $public = in_array($locked->visibility ?? 'public', ['public', 'unlisted'], true);
            $this->media->syncVersion($version, $public);

            $publishedAt = $locked->scheduled_publish_at;
            $revision = $locked->scheduled_revision;

            $locked->forceFill([
                'published_version_id' => $version->id,
                'scheduled_version_id' => null,
                'scheduled_publish_at' => null,
                'scheduled_revision' => null,
                'is_public' => true,
                'published_at' => $publishedAt,
                'first_published_at' => $locked->first_published_at ?? $publishedAt,
                'canonical_path' => $this->paths->canonicalFor($locked),
            ])->save();

            if ($revision !== null) {
                ArticleDraft::query()
                    ->where('article_id', $locked->id)
                    ->update(['published_revision' => $revision]);
            }

            $this->audit->log(null, 'article.scheduled_published', $locked, [
                'version_id' => $version->id,
                'version_no' => $version->version_no,
            ]);

            return $version->fresh();
        });
    }

    public function cancelSchedule(Article $article, ?User $actor = null): bool
    {
        return DB::transaction(function () use ($article, $actor) {
            $locked = Article::query()->whereKey($article->getKey())->lockForUpdate()->firstOrFail();

            if (! $locked->scheduled_version_id) {
                return false;
            }

            $versionNo = $locked->scheduledVersion?->version_no;
            $this->discardScheduled($locked);

            $this->audit->log($actor, 'article.schedule_cancelled', $locked, [
                'version_no' => $versionNo,
            ]);

            return true;
        });
    }

    /**
     * Drop the queued snapshot. The pointer must be cleared first: the foreign
     * key on articles.scheduled_version_id would block the delete otherwise.
     */
    private function discardScheduled(Article $article): void
    {
        $versionId = $article->scheduled_version_id;

        if (! $versionId) {
            return;
        }

        $article->forceFill([
            'scheduled_version_id' => null,
            'scheduled_publish_at' => null,
            'scheduled_revision' => null,
        ])->save();

        MediaUsage::query()
            ->where('owner_type', 'version')
            ->where('owner_id', $versionId)
            ->delete();

        ArticleVersion::query()->whereKey($versionId)->delete();
    }

    /**
     * The publish note is author-supplied prose shown to readers, so it is
     * trimmed and length-capped here rather than trusted from the request.
     */
    private function note(?string $note): ?string
    {
        $note = trim((string) $note);

        return $note === '' ? null : mb_substr($note, 0, 200);
    }

    private function excerpt(?string $excerpt, string $html): string
    {
        $excerpt = trim((string) $excerpt);

        if ($excerpt !== '') {
            return $excerpt;
        }

        $plain = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $plain = trim(preg_replace('/\s+/u', ' ', $plain) ?? '');

        return mb_substr($plain, 0, 160);
    }
}