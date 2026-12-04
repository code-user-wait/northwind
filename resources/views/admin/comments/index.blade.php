@extends('layouts.admin')

@section('title', '评论 · '.config('app.name'))

@section('admin-content')
    <div class="admin-topbar">
        <div>
            <h1>评论</h1>
            <p>默认进入待审队列。通过后才会出现在公开文章页。</p>
        </div>
    </div>

    <div class="tabs" role="tablist" aria-label="评论状态">
        @foreach (['pending' => '待审', 'approved' => '已通过', 'spam' => '垃圾', 'all' => '全部'] as $key => $label)
            <a class="tab {{ $status === $key ? 'is-active' : '' }}" href="{{ route('admin.comments.index', ['status' => $key]) }}">
                {{ $label }}
                @if (isset($counts[$key]))
                    <span>{{ $counts[$key] }}</span>
                @endif
            </a>
        @endforeach
    </div>

    <div class="panel">
        @if ($comments->isEmpty())
            <div class="empty-state" style="padding: 36px 20px;">
                <h2>这里很安静</h2>
                <p>当前状态下没有评论。</p>
            </div>
        @else
            @foreach ($comments as $comment)
                <article class="comment-admin">
                    <div>
                        <div class="comment-admin__meta">
                            <strong>{{ $comment->author_name }}</strong>
                            <span>{{ $comment->author_email }}</span>
                            <span>{{ $comment->created_at?->timezone(config('blog.timezone'))->format('Y-m-d H:i') }}</span>
                            <span class="badge {{ $comment->status === 'pending' ? 'badge--pending' : ($comment->status === 'spam' ? 'badge--spam' : 'badge--published') }}">
                                {{ $comment->statusLabel() }}
                            </span>
                        </div>
                        <p class="comment-admin__body">{{ $comment->body }}</p>
                        <p class="small muted" style="margin: 6px 0 0;">
                            文章：
                            @if ($comment->article)
                                <a href="{{ route('admin.articles.edit', $comment->article) }}">
                                    {{ $comment->article->draft?->title ?: '（无标题）' }}
                                </a>
                            @else
                                已删除
                            @endif
                        </p>
                    </div>

                    <div class="comment-admin__actions">
                        @if ($comment->status !== 'approved')
                            <form method="POST" action="{{ route('admin.comments.approve', $comment) }}">
                                @csrf
                                <button class="btn btn-sm" type="submit">通过</button>
                            </form>
                        @endif

                        @if ($comment->status !== 'spam')
                            <form method="POST" action="{{ route('admin.comments.spam', $comment) }}">
                                @csrf
                                <button class="btn btn-sm" type="submit">垃圾</button>
                            </form>
                        @endif

                        <form method="POST" action="{{ route('admin.comments.destroy', $comment) }}" onsubmit="return confirm('删除这条评论？');">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-sm btn-danger" type="submit">删除</button>
                        </form>
                    </div>
                </article>
            @endforeach
        @endif
    </div>

    @include('public.partials.pager', ['paginator' => $comments])
@endsection