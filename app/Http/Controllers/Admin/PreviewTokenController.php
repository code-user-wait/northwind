<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\PreviewToken;
use App\Services\PreviewTokens;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PreviewTokenController extends Controller
{
    public function store(Request $request, Article $article, PreviewTokens $tokens): RedirectResponse
    {
        $this->authorizeArticle('update', $article);

        $data = $request->validate([
            'version_id' => ['nullable', 'integer'],
        ]);

        $version = null;

        if (! empty($data['version_id'])) {
            $version = $article->versions()->whereKey($data['version_id'])->first();

            abort_unless($version, 404);
        }

        $issued = $tokens->issue($article, $version, $request->user());

        return $this->backToSharePanel($article)
            ->with('preview_link', route('preview.show', $issued['token']))
            ->with('status', '预览链接已生成：只显示这一次，请现在复制。');
    }

    public function destroy(Request $request, Article $article, PreviewToken $previewToken, PreviewTokens $tokens): RedirectResponse
    {
        $this->authorizeArticle('update', $article);

        abort_unless($previewToken->article_id === $article->id, 404);

        $tokens->revoke($previewToken, $request->user());

        return $this->backToSharePanel($article)->with('status', '预览链接已撤销。');
    }

    private function backToSharePanel(Article $article): RedirectResponse
    {
        return redirect()->to(route('admin.articles.edit', $article).'#share-preview');
    }
}
