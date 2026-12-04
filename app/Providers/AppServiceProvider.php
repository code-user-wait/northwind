<?php

namespace App\Providers;

use App\Models\Article;
use App\Models\Category;
use App\Policies\ArticlePolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::policy(Article::class, ArticlePolicy::class);

        View::composer('layouts.app', function ($view) {
            $view->with(
                'navCategories',
                Category::query()
                    ->where('show_in_nav', true)
                    ->orderBy('position')
                    ->orderBy('name')
                    ->get()
            );
        });
    }
}
