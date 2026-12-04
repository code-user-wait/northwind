<?php

namespace App\Http\Controllers;

use App\Models\Article;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SearchController extends Controller
{
    public function index(Request $request): View
    {
        $query = mb_substr(trim((string) $request->query('q', '')), 0, 100);

        if ($query === '') {
            $articles = Article::query()->whereRaw('1 = 0')->paginate(9);
        } else {
            $like = '%'.addcslashes($query, '%_\\').'%';

            $articles = Article::query()
                ->publiclyVisible()
                ->join('article_versions', 'articles.published_version_id', '=', 'article_versions.id')
                ->where(function ($builder) use ($like) {
                    $builder
                        ->where('article_versions.title', 'like', $like)
                        ->orWhere('article_versions.excerpt', 'like', $like)
                        ->orWhere('article_versions.body_html', 'like', $like);
                })
                ->select('articles.*')
                ->with(['publishedVersion', 'author', 'categories'])
                ->latest('articles.published_at')
                ->paginate(9)
                ->withQueryString();
        }

        return view('public.search', compact('query', 'articles'));
    }
}
