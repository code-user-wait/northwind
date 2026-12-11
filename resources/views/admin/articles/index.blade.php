@extends('layouts.admin')

@section('title', '文章 · '.config('app.name'))

@section('admin-content')
    <div class="admin-topbar">
        <div>
            <h1>文章</h1>
            <p>线上版本和工作草稿分开保存。改草稿不会影响读者，直到你再次发布。</p>
        </div>
        <a class="btn btn-primary" href="{{ route('admin.articles.create') }}">
            <x-icon name="plus" :size="15" /> 新建文章
        </a>
    </div>

    <div class="admin-grid">
        <div class="panel">
            @if ($articles->isEmpty())
                <div class="empty-state" style="padding: 42px 20px;">
                    <h2>还没有文章</h2>
                    <p>先写一篇草稿，发布后它会出现在首页。</p>
                    <a class="btn btn-primary" href="{{ route('admin.articles.create') }}">新建文章</a>
                </div>
            @else
                <table class="table">
                    <thead>
                        <tr>
                            <th>标题</th>
                            <th>状态</th>
                            <th>作者</th>
                            <th>更新时间</th>
                            <th>操作</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($articles as $article)
                            <tr>
                                <td>
                                    <a class="table__title" href="{{ route('admin.articles.edit', $article) }}">
                                        {{ $article->draft?->title ?: '（无标题草稿）' }}
                                    </a>
                                    @if ($article->isPublished() && $article->draft && $article->draft->revision !== $article->draft->published_revision)
                                        <span class="badge badge--muted" style="margin-left: 6px;">草稿有改动</span>
                                    @endif
                                    @if (($article->visibility ?? 'public') !== 'public')
                                        <span class="badge badge--muted" style="margin-left: 6px;">{{ $article->visibilityLabel() }}</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge {{ $article->isPublished() ? 'badge--published' : 'badge--draft' }}">
                                        {{ $article->statusLabel() }}
                                    </span>
                                </td>
                                <td class="muted">{{ $article->author?->name ?? '—' }}</td>
                                <td class="muted">{{ $article->updated_at?->timezone(config('blog.timezone'))->format('Y-m-d H:i') }}</td>
                                <td>
                                    <div class="table__actions">
                                        <a href="{{ route('admin.articles.edit', $article) }}">编辑</a>
                                        <a href="{{ route('admin.articles.preview', $article) }}" target="_blank" rel="noopener">预览</a>
                                        @if ($article->isPublished())
                                            <a href="{{ $article->publicUrl() }}" target="_blank" rel="noopener">查看</a>
                                            <form method="POST" action="{{ route('admin.articles.unpublish', $article) }}" onsubmit="return confirm('撤下后读者打开链接会看到 404，确定吗？');">
                                                @csrf
                                                <button class="link-button" type="submit">撤下</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>

        <div class="panel panel--paper">
            <div class="panel-head">
                <h2>最近操作</h2>
            </div>
            @if ($audits->isEmpty())
                <p class="muted small" style="margin: 0;">还没有操作记录。</p>
            @else
                <ul class="audit-list">
                    @foreach ($audits as $audit)
                        <li>
                            <span>
                                <strong>{{ $audit->action }}</strong>
                                @if ($audit->subject_id)
                                    · #{{ $audit->subject_id }}
                                @endif
                            </span>
                            <span>{{ $audit->created_at?->timezone(config('blog.timezone'))->format('m-d H:i') }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>

    @if ($articles->hasPages())
        @include('public.partials.pager', ['paginator' => $articles])
    @endif
@endsection