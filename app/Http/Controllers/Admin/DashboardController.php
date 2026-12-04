<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Comment;
use App\Models\Series;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $stats = [
            'published' => Article::query()->publiclyVisible()->count(),
            'drafts' => Article::query()
                ->where('is_public', false)
                ->whereNull('published_version_id')
                ->count(),
            'pending_comments' => Comment::query()->where('status', 'pending')->count(),
            'series' => Series::query()->count(),
        ];

        $recentArticles = Article::query()
            ->with(['author', 'draft', 'publishedVersion'])
            ->latest('updated_at')
            ->limit(6)
            ->get();

        $recentComments = Comment::query()
            ->with('article')
            ->latest()
            ->limit(5)
            ->get();

        return view('admin.dashboard', compact('stats', 'recentArticles', 'recentComments'));
    }
}
