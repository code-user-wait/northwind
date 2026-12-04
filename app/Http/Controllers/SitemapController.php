<?php

namespace App\Http\Controllers;

use App\Models\Article;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function index(): Response
    {
        $articles = Article::query()
            ->publiclyVisible()
            ->latest('published_at')
            ->get();

        return response()
            ->view('public.sitemap', compact('articles'))
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
