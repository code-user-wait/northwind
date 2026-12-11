@extends('layouts.admin')

@section('title', '历史版本 · '.config('app.name'))

@section('admin-content')
    <div class="admin-topbar">
        <div>
            <h1>历史版本</h1>
            <p>{{ $article->draft?->title ?: '（无标题）' }} · 恢复只会覆盖工作草稿，线上版本不变。</p>
        </div>
        <a class="btn btn-ghost" href="{{ route('admin.articles.edit', $article) }}">返回编辑</a>
    </div>

    <div class="panel">
        @if ($versions->isEmpty())
            <div class="empty-state" style="padding: 36px 20px;">
                <h2>还没有发布版本</h2>
                <p>第一次发布后，这里会保留每次发布的快照。</p>
            </div>
        @else
            <table class="table">
                <thead>
                    <tr>
                        <th>版本</th>
                        <th>标题</th>
                        <th>更新说明</th>
                        <th>发布时间</th>
                        <th>作者</th>
                        <th>操作</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($versions as $index => $version)
                        <tr>
                            <td>
                                <strong>v{{ $version->version_no }}</strong>
                                @if ($article->published_version_id === $version->id)
                                    <span class="badge badge--published" style="margin-left: 6px;">线上</span>
                                @endif
                            </td>
                            <td>{{ $version->title }}</td>
                            <td class="muted">{{ $version->note ?? '—' }}</td>
                            <td class="muted">{{ $version->created_at?->timezone(config('blog.timezone'))->format('Y-m-d H:i') }}</td>
                            <td class="muted">{{ $version->creator?->name ?? '—' }}</td>
                            <td>
                                <div class="table__actions">
                                    <a
                                        class="btn btn-sm"
                                        href="{{ route('admin.articles.compare', [$article, 'from' => $versions->get($index + 1)?->id ?? 'none', 'to' => $version->id]) }}"
                                    >与上一版对比</a>
                                    <form method="POST" action="{{ route('admin.articles.versions.restore', [$article, $version]) }}" onsubmit="return confirm('把这个版本复制到工作草稿？线上版本不会改变。');">
                                        @csrf
                                        <button class="btn btn-sm" type="submit">恢复为草稿</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
@endsection