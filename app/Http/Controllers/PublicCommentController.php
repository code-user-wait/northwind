<?php

namespace App\Http\Controllers;

use App\Models\Article;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class PublicCommentController extends Controller
{
    public function store(Request $request, Article $article): RedirectResponse
    {
        abort_unless($article->isPublished() && $article->comments_enabled, 404);

        if ($request->filled('website')) {
            return back()->with('status', '评论已提交，审核后显示。');
        }

        $key = 'comment:'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 3)) {
            throw ValidationException::withMessages([
                'body' => '评论太频繁了，请稍后再试。',
            ]);
        }

        $data = $request->validate([
            'author_name' => ['required', 'string', 'max:80'],
            'author_email' => ['required', 'string', 'email', 'max:191'],
            'body' => ['required', 'string', 'min:2', 'max:2000'],
        ]);

        RateLimiter::hit($key, 600);

        $article->comments()->create([
            'author_name' => $data['author_name'],
            'author_email' => $data['author_email'],
            'body' => $data['body'],
            'status' => 'pending',
            'ip_hash' => hash('sha256', (string) $request->ip().config('app.key')),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 255),
        ]);

        return redirect()
            ->to(url('/'.$article->canonical_path).'#comments')
            ->with('status', '评论已提交，审核后显示。');
    }
}
