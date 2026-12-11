<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\ArticleVersion;
use App\Services\ArticleDiff;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ArticleCompareController extends Controller
{
    public function show(Request $request, Article $article, ArticleDiff $diff): View
    {
        $this->authorizeArticle('update', $article);

        // Default to "what would publishing change": old on the left, new on
        // the right, so additions read as "this is about to go live".
        $from = $this->side($article, (string) $request->query('from', 'published'));
        $to = $this->side($article, (string) $request->query('to', 'draft'));

        return view('admin.articles.compare', [
            'article' => $article,
            'from' => $from,
            'to' => $to,
            'body' => $diff->body($from['body'], $to['body']),
            'metaChanges' => $diff->meta($from, $to),
            'versions' => $article->versions()->latest('version_no')->get(),
        ]);
    }

    /**
     * Resolve one side of the comparison: the working draft, the published
     * version, a specific version id, or nothing at all.
     *
     * @return array{key: string, label: string, title: string, excerpt: string, cover_image: string, body: string}
     */
    private function side(Article $article, string $key): array
    {
        if ($key === 'none') {
            return $this->emptySide('none', '空白');
        }

        if ($key === 'draft') {
            $draft = $article->draft;

            if (! $draft) {
                return $this->emptySide('draft', '工作草稿（空）');
            }

            return [
                'key' => 'draft',
                'label' => '工作草稿 · 修订 '.$draft->revision,
                'title' => (string) $draft->title,
                'excerpt' => (string) $draft->excerpt,
                'cover_image' => (string) $draft->cover_image,
                'body' => (string) $draft->body_markdown,
            ];
        }

        if ($key === 'published') {
            $version = $article->publishedVersion;

            if (! $version) {
                return $this->emptySide('published', '线上版本（尚未发布）');
            }

            return $this->versionSide($version, 'published', '线上版本');
        }

        if (ctype_digit($key)) {
            $version = $article->versions()->whereKey((int) $key)->first();

            abort_unless($version, 404);

            return $this->versionSide($version, (string) $version->id, '历史版本');
        }

        abort(404);
    }

    /**
     * @return array{key: string, label: string, title: string, excerpt: string, cover_image: string, body: string}
     */
    private function versionSide(ArticleVersion $version, string $key, string $prefix): array
    {
        return [
            'key' => $key,
            'label' => $prefix.' v'.$version->version_no,
            'title' => (string) $version->title,
            'excerpt' => (string) $version->excerpt,
            'cover_image' => (string) $version->cover_image,
            'body' => (string) $version->body_markdown,
        ];
    }

    /**
     * @return array{key: string, label: string, title: string, excerpt: string, cover_image: string, body: string}
     */
    private function emptySide(string $key, string $label): array
    {
        return [
            'key' => $key,
            'label' => $label,
            'title' => '',
            'excerpt' => '',
            'cover_image' => '',
            'body' => '',
        ];
    }
}
