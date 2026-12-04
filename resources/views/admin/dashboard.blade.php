@extends('layouts.admin')

@section('title', '仪表盘 · '.config('app.name'))

@section('admin-content')
    <div class="admin-topbar">
        <div>
            <h1>仪表盘</h1>
            <p>今天先写哪一篇？线上版本和工作草稿是分开的，放心改。</p>
        </div>
        <a class="btn btn-primary" href="{{ route('admin.articles.create') }}">
            <x-icon name="plus" :size="15" /> 新建文章
        </a>
    </div>

    <div class="stat-grid">
        <div class="stat-card">
            <div class="stat-card__label">已发布</div>
            <div class="stat-card__value">{{ $stats['published'] }}</div>
            <div class="stat-card__hint">读者现在能看到的文章</div>
        </div>
        <div class="stat-card">
            <div class="stat-card__label">草稿</div>
            <div class="stat-card__value">{{ $stats['drafts'] }}</div>
            <div class="stat-card__hint">还没有发布的内容</div>
        </div>
        <div class="stat-card">
            <div class="stat-card__label">待审评论</div>
            <div class="stat-card__value">{{ $stats['pending_comments'] }}</div>
            <div class="stat-card__hint">需要你确认后才会显示</div>
        </div>
        <div class="stat-card">
            <div class="stat-card__label">专栏</div>
            <div class="stat-card__value">{{ $stats['series'] }}</div>
            <div class="stat-card__hint">按顺序阅读的内容集合</div>
        </div>
    </div>

    <div class="admin-grid">
        <div class="panel">
            <div class="panel-head">
                <h2>最近编辑</h2>
                <a href="{{ route('admin.articles.index') }}">全部文章 →</a>
            </div>

            @if ($recentArticles->isEmpty())
                <p class="muted small" style="margin: 0;">还没有文章。先写第一篇。</p>
            @else
                <table class="table">
                    <thead>
                        <tr>
                            <th>标题</th>
                            <th>状态</th>
                            <th>更新时间</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($recentArticles as $article)
                            <tr>
                                <td>
                                    <a class="table__title" href="{{ route('admin.articles.edit', $article) }}">
                                        {{ $article->draft?->title ?: '（无标题草稿）' }}
                                    </a>
                                </td>
                                <td>
                                    <span class="badge {{ $article->isPublished() ? 'badge--published' : 'badge--draft' }}">
                                        {{ $article->statusLabel() }}
                                    </span>
                                </td>
                                <td class="muted">
                                    {{ $article->updated_at?->timezone(config('blog.timezone'))->format('m-d H:i') }}
                                </td>
                                <td>
                                    <div class="table__actions">
                                        <a href="{{ route('admin.articles.edit', $article) }}">编辑</a>
                                        @if ($article->isPublished())
                                            <a href="{{ $article->publicUrl() }}" target="_blank" rel="noopener">查看</a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>

        <div class="stack">
            <div class="panel">
                <div class="panel-head">
                    <h2>最新评论</h2>
                    <a href="{{ route('admin.comments.index') }}">审核 →</a>
                </div>

                @if ($recentComments->isEmpty())
                    <p class="muted small" style="margin: 0;">还没有评论。</p>
                @else
                    <div class="stack" style="gap: 14px;">
                        @foreach ($recentComments as $comment)
                            <div>
                                <div class="comment-admin__meta">
                                    <strong>{{ $comment->author_name }}</strong>
                                    <span class="badge {{ $comment->status === 'pending' ? 'badge--pending' : ($comment->status === 'spam' ? 'badge--spam' : 'badge--published') }}">
                                        {{ $comment->statusLabel() }}
                                    </span>
                                    <span>{{ $comment->created_at?->timezone(config('blog.timezone'))->format('m-d H:i') }}</span>
                                </div>
                                <p class="comment-admin__body" style="font-size: .8rem;">{{ \Illuminate\Support\Str::limit($comment->body, 90) }}</p>
                                <p class="small muted" style="margin: 4px 0 0;">{{ $comment->article?->draft?->title }}</p>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="panel panel--paper">
                <div class="panel-head">
                    <h2>快速整理</h2>
                </div>
                <div class="stack" style="gap: 8px;">
                    <a class="text-link" href="{{ route('admin.categories.index') }}"><x-icon name="folder" :size="14" /> 管理分类</a>
                    <a class="text-link" href="{{ route('admin.tags.index') }}"><x-icon name="tag" :size="14" /> 管理标签</a>
                    <a class="text-link" href="{{ route('admin.series.index') }}"><x-icon name="layers" :size="14" /> 管理专栏</a>
                </div>
            </div>
        </div>
    </div>
@endsection