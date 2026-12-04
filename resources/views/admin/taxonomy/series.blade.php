@extends('layouts.admin')

@section('title', '专栏 · '.config('app.name'))

@section('admin-content')
    <div class="admin-topbar">
        <div>
            <h1>专栏</h1>
            <p>专栏决定阅读顺序。文章链接不会因为调整顺序而改变。</p>
        </div>
    </div>

    <div class="taxonomy-layout">
        <div class="panel">
            <div class="panel-head">
                <h2>全部专栏</h2>
                <span class="small muted">{{ $series->count() }} 个</span>
            </div>

            @forelse ($series as $item)
                <details class="taxonomy-item">
                    <summary>
                        <strong>{{ $item->name }}</strong>
                        <span>{{ $item->slug }} · {{ $item->articles_count }} 篇 · 排序 {{ $item->position }}</span>
                    </summary>

                    <div class="taxonomy-item__form">
                        <form method="POST" action="{{ route('admin.series.update', $item) }}">
                            @csrf
                            @method('PATCH')
                            <div class="form-row">
                                <div class="form-field">
                                    <label>名称</label>
                                    <input type="text" name="name" value="{{ $item->name }}" required maxlength="80">
                                </div>
                                <div class="form-field">
                                    <label>排序</label>
                                    <input type="number" name="position" value="{{ $item->position }}" min="0" max="9999">
                                </div>
                            </div>
                            <div class="form-field">
                                <label>描述</label>
                                <textarea name="description" maxlength="800" style="min-height: 80px;">{{ $item->description }}</textarea>
                            </div>
                            <div class="table__actions">
                                <button class="btn btn-sm" type="submit">保存</button>
                                <a class="btn btn-sm" href="{{ route('series.show', $item) }}" target="_blank" rel="noopener">查看</a>
                            </div>
                        </form>

                        @if ($item->articles_count === 0)
                            <form method="POST" action="{{ route('admin.series.destroy', $item) }}" onsubmit="return confirm('删除这个专栏？');">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-danger" type="submit">删除专栏</button>
                            </form>
                        @endif
                    </div>
                </details>
            @empty
                <p class="muted small" style="margin: 0;">还没有专栏。</p>
            @endforelse
        </div>

        <div class="panel panel--paper">
            <div class="panel-head">
                <h2>新建专栏</h2>
            </div>
            <form method="POST" action="{{ route('admin.series.store') }}">
                @csrf
                <div class="form-field">
                    <label for="series-name">名称</label>
                    <input id="series-name" type="text" name="name" required maxlength="80" placeholder="例如：从零搭一个博客">
                </div>
                <div class="form-field">
                    <label for="series-description">描述</label>
                    <textarea id="series-description" name="description" maxlength="800" style="min-height: 80px;" placeholder="这套专栏讲什么？"></textarea>
                </div>
                <div class="form-field">
                    <label for="series-position">排序</label>
                    <input id="series-position" type="number" name="position" value="0" min="0" max="9999">
                </div>
                <button class="btn btn-primary btn-block" type="submit">创建专栏</button>
            </form>
        </div>
    </div>
@endsection