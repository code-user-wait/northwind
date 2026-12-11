<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CommentController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status', 'pending');
        $user = $request->user();

        if (! in_array($status, ['pending', 'approved', 'spam', 'all'], true)) {
            $status = 'pending';
        }

        $scoped = fn () => Comment::query()
            ->when(! $user->isAdmin(), fn ($query) => $query->whereHas(
                'article',
                fn ($articleQuery) => $articleQuery->where('author_id', $user->id)
            ));

        $comments = $scoped()
            ->with('article')
            ->when($status !== 'all', fn ($query) => $query->where('status', $status))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $counts = [
            'pending' => $scoped()->where('status', 'pending')->count(),
            'approved' => $scoped()->where('status', 'approved')->count(),
            'spam' => $scoped()->where('status', 'spam')->count(),
        ];

        return view('admin.comments.index', compact('comments', 'status', 'counts'));
    }

    public function approve(Request $request, Comment $comment, AuditLogger $audit): RedirectResponse
    {
        $this->authorizeComment($request->user(), $comment);

        $comment->update(['status' => 'approved']);
        $audit->log($request->user(), 'comment.approved', $comment);

        return back()->with('status', '评论已通过。');
    }

    public function spam(Request $request, Comment $comment, AuditLogger $audit): RedirectResponse
    {
        $this->authorizeComment($request->user(), $comment);

        $comment->update(['status' => 'spam']);
        $audit->log($request->user(), 'comment.spam', $comment);

        return back()->with('status', '评论已标记为垃圾。');
    }

    public function destroy(Request $request, Comment $comment, AuditLogger $audit): RedirectResponse
    {
        $this->authorizeComment($request->user(), $comment);

        $audit->log($request->user(), 'comment.deleted', $comment);
        $comment->delete();

        return back()->with('status', '评论已删除。');
    }

    /**
     * Authors may only moderate comments that belong to their own articles.
     */
    private function authorizeComment(User $user, Comment $comment): void
    {
        if ($user->isAdmin()) {
            return;
        }

        $article = $comment->article;

        abort_unless($article && $article->author_id === $user->id, 404);
    }
}