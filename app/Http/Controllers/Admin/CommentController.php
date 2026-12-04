<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CommentController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status', 'pending');

        if (! in_array($status, ['pending', 'approved', 'spam', 'all'], true)) {
            $status = 'pending';
        }

        $comments = Comment::query()
            ->with('article')
            ->when($status !== 'all', fn ($query) => $query->where('status', $status))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $counts = [
            'pending' => Comment::query()->where('status', 'pending')->count(),
            'approved' => Comment::query()->where('status', 'approved')->count(),
            'spam' => Comment::query()->where('status', 'spam')->count(),
        ];

        return view('admin.comments.index', compact('comments', 'status', 'counts'));
    }

    public function approve(Request $request, Comment $comment, AuditLogger $audit): RedirectResponse
    {
        $comment->update(['status' => 'approved']);
        $audit->log($request->user(), 'comment.approved', $comment);

        return back()->with('status', '评论已通过。');
    }

    public function spam(Request $request, Comment $comment, AuditLogger $audit): RedirectResponse
    {
        $comment->update(['status' => 'spam']);
        $audit->log($request->user(), 'comment.spam', $comment);

        return back()->with('status', '评论已标记为垃圾。');
    }

    public function destroy(Request $request, Comment $comment, AuditLogger $audit): RedirectResponse
    {
        $audit->log($request->user(), 'comment.deleted', $comment);
        $comment->delete();

        return back()->with('status', '评论已删除。');
    }
}
