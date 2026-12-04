@extends('layouts.admin')

@section('title', '标签 · '.config('app.name'))

@section('admin-content')
    <div class="admin-topbar">
        <div>
            <h1>标签</h1>
            <p>标签用于关联主题，不进入顶部导航，也不改变文章链接。</p>
        </div>
    </div>

    <div class="taxonomy-layout">
        <div class="panel">
            <div class="panel-head">
                <h2>全部标签</h2>
                <span class="small muted">{{ $tags->count() }} 个</span>
            </div>

            @forelse ($tags as $tag)
                <details class="taxonomy-item">
                    <summary>
                        <strong>#{{ $tag->name }}</strong>
                        <span>{{ $tag->slug }} · {{ $tag->articles_count }} 篇</span>
                    </summary>

                    <div class="taxonomy-item__form">
                        <form method="POST" action="{{ route('admin.tags.update', $tag) }}">
                            @csrf
                            @method('PATCH')
                            <div class="form-field">
                                <label>名称</label>
                                <input type="text" name="name" value="{{ $tag->name }}" required maxlength="60">
                            </div>
                            <div class="table__actions">
                                <button class="btn btn-sm" type="submit">保存</button>
                            </div>
                        </form>

                        @if ($tag->articles_count === 0)
                            <form method="POST" action="{{ route('admin.tags.destroy', $tag) }}" onsubmit="return confirm('删除这个标签？');">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-danger" type="submit">删除标签</button>
                            </form>
                        @endif
                    </div>
                </details>
            @empty
                <p class="muted small" style="margin: 0;">还没有标签。</p>
            @endforelse
        </div>

        <div class="panel panel--paper">
            <div class="panel-head">
                <h2>新建标签</h2>
            </div>
            <form method="POST" action="{{ route('admin.tags.store') }}">
                @csrf
                <div class="form-field">
                    <label for="tag-name">名称</label>
                    <input id="tag-name" type="text" name="name" required maxlength="60" placeholder="例如：Laravel">
                </div>
                <button class="btn btn-primary btn-block" type="submit">创建标签</button>
            </form>
        </div>
    </div>
@endsection