<?php

namespace App\Http\Controllers;

use App\Services\ArticleHtml;
use App\Services\MarkdownRenderer;
use App\Services\PreviewTokens;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PreviewController extends Controller
{
    public function show(
        Request $request,
        string $token,
        PreviewTokens $tokens,
        MarkdownRenderer $renderer,
        ArticleHtml $articleHtml,
    ): Response {
        $preview = $tokens->resolve($token);

        abort_unless($preview && $preview->article, 404);

        $article = $preview->article;

        if ($preview->version_id !== null) {
            $version = $preview->version;

            abort_unless($version && $version->article_id === $article->id, 404);

            $html = (string) $version->body_html;
            $title = (string) $version->title;
            $excerpt = $version->excerpt;
            $cover = $version;
            $owner = 'version:'.$version->id;
            $label = '历史版本 v'.$version->version_no;
        } else {
            $draft = $article->draft;

            abort_unless($draft, 404);

            $html = $renderer->render((string) $draft->body_markdown);
            $title = (string) $draft->title;
            $excerpt = $draft->excerpt;
            $cover = $draft;
            $owner = 'draft:'.$draft->id;
            $label = '最新草稿 · 修订 '.$draft->revision;
        }

        $this->grantMediaAccess($request, $owner, $preview->expires_at->timestamp);

        $content = $articleHtml->withAnchors($html);

        return response()
            ->view('public.preview', [
                'article' => $article,
                'version' => $cover,
                'title' => $title,
                'excerpt' => $excerpt,
                'label' => $label,
                'content' => $content,
                'expiresAt' => $preview->expires_at,
            ])
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Cache-Control', 'no-store, private')
            ->header('Referrer-Policy', 'no-referrer');
    }

    private function grantMediaAccess(Request $request, string $owner, int $expiresAt): void
    {
        $grants = $request->session()->get(PreviewTokens::SESSION_KEY, []);

        if (! is_array($grants)) {
            $grants = [];
        }

        $now = now()->timestamp;
        $grants = array_filter($grants, fn ($expiry) => is_numeric($expiry) && (int) $expiry >= $now);

        $grants[$owner] = $expiresAt;

        $request->session()->put(PreviewTokens::SESSION_KEY, array_slice($grants, -20, 20, true));
    }
}
