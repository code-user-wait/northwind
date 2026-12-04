<?php

namespace App\Http\Controllers;

use App\Models\Article;
use Illuminate\Support\Facades\Gate;

abstract class Controller
{
    protected function authorizeArticle(string $ability, Article $article): void
    {
        if (! Gate::allows($ability, $article)) {
            abort(404);
        }
    }
}
