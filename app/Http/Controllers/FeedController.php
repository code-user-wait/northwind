<?php

namespace App\Http\Controllers;

use App\Models\Article;
use Illuminate\Http\Response;

class FeedController extends Controller
{
    public function index(): Response
    {
        $articles = Article::query()
            ->publiclyVisible()
            ->with(['publishedVersion', 'author'])
            ->latest('published_at')
            ->limit(30)
            ->get();

        return response()
            ->view('public.feed', compact('articles'))
            ->header('Content-Type', 'application/rss+xml; charset=UTF-8');
    }
}
