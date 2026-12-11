<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Comment;
use App\Models\Series;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $admin = $user->isAdmin();

        $articles = fn (): Builder => Article::query()->when(! $admin, fn (Builder $query) => $query->ownedBy($user));

        $stats = [
            'published' => $articles()->publiclyVisible()->count(),
            'drafts' => $articles()
                ->where('is_public', false)
                ->whereNull('published_version_id')
                ->count(),
            'pending_comments' => Comment::query()
                ->when(! $admin, fn (Builder $query) => $query->whereHas(
                    'article',
                    fn (Builder $articleQuery) => $articleQuery->where('author_id', $user->id)
                ))
                ->where('status', 'pending')
                ->count(),
            'series' => $admin
                ? Series::query()->count()
                : Series::query()->whereHas(
                    'articles',
                    fn (Builder $query) => $query->where('author_id', $user->id)
                )->count(),
        ];

        $recentArticles = $articles()
            ->with(['author', 'draft', 'publishedVersion'])
            ->latest('updated_at')
            ->limit(6)
            ->get();

        $recentComments = Comment::query()
            ->when(! $admin, fn (Builder $query) => $query->whereHas(
                'article',
                fn (Builder $articleQuery) => $articleQuery->where('author_id', $user->id)
            ))
            ->with('article')
            ->latest()
            ->limit(5)
            ->get();

        return view('admin.dashboard', compact('stats', 'recentArticles', 'recentComments'));
    }
}