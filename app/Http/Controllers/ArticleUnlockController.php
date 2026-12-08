<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Services\ArticleAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class ArticleUnlockController extends Controller
{
    public function store(Request $request, Article $article, ArticleAccess $access): RedirectResponse
    {
        abort_unless($article->isPublished() && $article->visibility === 'password', 404);

        $request->validate([
            'password' => ['required', 'string', 'max:72'],
        ]);

        $key = 'article-unlock:'.$article->id.'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'password' => '尝试次数太多，请稍后再试。',
            ]);
        }

        if (! $access->unlock($article, (string) $request->input('password'))) {
            RateLimiter::hit($key, 60);

            throw ValidationException::withMessages([
                'password' => '密码不正确。',
            ]);
        }

        RateLimiter::clear($key);

        return redirect()->to(url('/'.$article->canonical_path));
    }
}
