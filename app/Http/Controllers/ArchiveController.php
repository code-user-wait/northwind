<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Category;
use App\Models\Series;
use App\Models\Tag;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;

class ArchiveController extends Controller
{
    public function category(Category $category): View
    {
        $articles = $this->baseQuery()
            ->whereHas('categories', fn (Builder $query) => $query->whereKey($category->id))
            ->latest('published_at')
            ->paginate(9)
            ->withQueryString();

        return view('public.archive', [
            'title' => $category->name,
            'description' => $category->description ?: '这个分类下的公开文章。',
            'articles' => $articles,
            'type' => 'category',
            'term' => $category,
        ]);
    }

    public function tag(Tag $tag): View
    {
        $articles = $this->baseQuery()
            ->whereHas('tags', fn (Builder $query) => $query->whereKey($tag->id))
            ->latest('published_at')
            ->paginate(9)
            ->withQueryString();

        return view('public.archive', [
            'title' => '#'.$tag->name,
            'description' => '带有这个标签的公开文章。',
            'articles' => $articles,
            'type' => 'tag',
            'term' => $tag,
        ]);
    }

    public function series(Series $series): View
    {
        $articles = $this->baseQuery()
            ->where('series_id', $series->id)
            ->orderBy('series_position')
            ->orderBy('id')
            ->paginate(12)
            ->withQueryString();

        return view('public.archive', [
            'title' => $series->name,
            'description' => $series->description ?: '按顺序阅读这个专栏。',
            'articles' => $articles,
            'type' => 'series',
            'term' => $series,
        ]);
    }

    private function baseQuery(): Builder
    {
        return Article::query()
            ->publiclyVisible()
            ->with(['publishedVersion', 'author', 'categories', 'series']);
    }
}
