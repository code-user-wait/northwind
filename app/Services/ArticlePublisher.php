<?php

namespace App\Services;

use App\Exceptions\StaleDraftException;
use App\Models\Article;
use App\Models\ArticleDraft;
use App\Models\ArticleVersion;
use App\Models\User;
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

    public function publish(Article $article, int $baseRevision, User $actor): ArticleVersion
    {
        return DB::transaction(function () use ($article, $baseRevision, $actor) {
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

            $versionNo = $locked->version_counter + 1;
            $html = $this->renderer->render($body);

            $version = ArticleVersion::create([
                'article_id' => $locked->id,
                'version_no' => $versionNo,
                'title' => $title,
                'excerpt' => $this->excerpt($draft->excerpt, $html),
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
                'scheduled_version_id' => null,
                'scheduled_publish_at' => null,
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
