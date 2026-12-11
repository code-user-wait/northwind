<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Category;
use App\Models\Series;
use App\Services\ArticleAccess;
use App\Services\ArticleHtml;
use App\Services\PathService;
use App\Services\PublicArticleResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $featured = Article::query()
            ->publiclyVisible()
            ->with(['publishedVersion', 'author', 'categories', 'series'])
            ->latest('published_at')
            ->first();

        $articles = Article::query()
            ->publiclyVisible()
            ->with(['publishedVersion', 'author', 'categories', 'series'])
            ->when($featured, fn ($query) => $query->whereKeyNot($featured->id))
            ->latest('published_at')
            ->paginate(9);

        $seriesList = Series::query()
            ->with(['publishedArticles.publishedVersion', 'publishedArticles.author'])
            ->orderBy('position')
            ->orderBy('name')
            ->get()
            ->filter(fn (Series $series) => $series->publishedArticles->isNotEmpty())
            ->take(3);

        $categories = Category::query()
            ->where('show_in_nav', true)
            ->orderBy('position')
            ->orderBy('name')
            ->get();

        return view('public.home', compact('featured', 'articles', 'seriesList', 'categories'));
    }

    public function show(
        Request $request,
        string $path,
        PublicArticleResolver $resolver,
        PathService $paths,
        ArticleHtml $articleHtml,
        ArticleAccess $access,
    ): View|RedirectResponse|Response {
        if (! $paths->isCanonicalInput($path)) {
            $target = url('/'.$paths->normalize($path));
            $query = $request->getQueryString();

            return redirect()->to($query ? $target.'?'.$query : $target, 301);
        }

        $article = $resolver->find($path);

        abort_unless($article && $article->publishedVersion, 404);

        if ($article->visibility === 'private') {
            $user = $request->user();

            abort_unless($user && ($user->isAdmin() || $article->author_id === $user->id), 404);
        }

        if ($article->visibility === 'password' && ! $access->isUnlocked($article)) {
            return response()
                ->view('public.password', compact('article'))
                ->header('Cache-Control', 'no-store, private')
                ->header('X-Robots-Tag', 'noindex, nofollow');
        }

        $article->loadMissing(['categories', 'tags', 'series', 'approvedComments']);

        $version = $article->publishedVersion;
        $content = $articleHtml->withAnchors($version->body_html);

        $primaryCategory = $article->categories
            ->first(fn ($category) => (bool) $category->pivot->is_primary)
            ?? $article->categories->first();

        $related = Article::query()
            ->publiclyVisible()
            ->with(['publishedVersion', 'author', 'categories'])
            ->whereKeyNot($article->id)
            ->when($primaryCategory, fn ($query) => $query->whereHas(
                'categories',
                fn ($categoryQuery) => $categoryQuery->whereKey($primaryCategory->id)
            ))
            ->latest('published_at')
            ->limit(3)
            ->get();

        if ($related->count() < 3 && $primaryCategory) {
            $related = $related->merge(
                Article::query()
                    ->publiclyVisible()
                    ->with(['publishedVersion', 'author', 'categories'])
                    ->whereKeyNot($article->id)
                    ->whereNotIn('id', $related->pluck('id'))
                    ->latest('published_at')
                    ->limit(3 - $related->count())
                    ->get()
            );
        }

        $seriesArticles = collect();
        $seriesPrevious = null;
        $seriesNext = null;
        $seriesPosition = null;

        if ($article->series) {
            $seriesArticles = $article->series->publishedArticles()
                ->with('publishedVersion')
                ->get();

            $index = $seriesArticles->search(fn ($item) => $item->id === $article->id);

            if ($index !== false) {
                $seriesPosition = $index + 1;
                $seriesPrevious = $index > 0 ? $seriesArticles[$index - 1] : null;
                $seriesNext = $index < $seriesArticles->count() - 1 ? $seriesArticles[$index + 1] : null;
            }
        }

        // Publish notes for versions that have actually been live. A pending
        // scheduled version gets a higher version_no, so it is excluded.
        $updates = $article->versions()
            ->where('version_no', '<=', $version->version_no)
            ->whereNotNull('note')
            ->orderByDesc('version_no')
            ->get(['id', 'version_no', 'note', 'created_at']);

        $comments = $article->comments_enabled && $article->visibility === 'public'
            ? $article->approvedComments()->get()
            : collect();

        return view('public.show', [
            'article' => $article,
            'version' => $version,
            'content' => $content,
            'primaryCategory' => $primaryCategory,
            'related' => $related,
            'seriesArticles' => $seriesArticles,
            'seriesPrevious' => $seriesPrevious,
            'seriesNext' => $seriesNext,
            'seriesPosition' => $seriesPosition,
            'comments' => $comments,
            'updates' => $updates,
        ]);
    }
}
