@extends('layouts.admin')

@section('title', '分类 · '.config('app.name'))

@section('admin-content')
    <div class="admin-topbar">
        <div>
            <h1>分类</h1>
            <p>分类用于站点导航和归档。每篇文章有一个主分类，也可以属于多个分类。</p>
        </div>
    </div>

    <div class="taxonomy-layout">
        <div class="panel">
            <div class="panel-head">
                <h2>全部分类</h2>
                <span class="small muted">{{ $categories->count() }} 个</span>
            </div>

            @forelse ($categories as $category)
                <details class="taxonomy-item">
                    <summary>
                        <strong>
                            {{ $category->name }}
                            @if ($category->is_default)
                                <span class="badge badge--muted">默认</span>
                            @endif
                        </strong>
                        <span>{{ $category->slug }} · {{ $category->articles_count }} 篇 @if ($category->show_in_nav) · 导航 @endif</span>
                    </summary>

                    <div class="taxonomy-item__form">
                        <form method="POST" action="{{ route('admin.categories.update', $category) }}">
                            @csrf
                            @method('PATCH')
                            <div class="form-row">
                                <div class="form-field">
                                    <label>名称</label>
                                    <input type="text" name="name" value="{{ $category->name }}" required maxlength="80">
                                </div>
                                <div class="form-field">
                                    <label>排序</label>
                                    <input type="number" name="position" value="{{ $category->position }}" min="0" max="9999">
                                </div>
                            </div>
                            <div class="form-field">
                                <label>描述</label>
                                <textarea name="description" maxlength="500" style="min-height: 70px;">{{ $category->description }}</textarea>
                            </div>
                            <label class="checkbox-row" style="margin-bottom: 10px;">
                                <input type="checkbox" name="show_in_nav" value="1" @checked($category->show_in_nav)>
                                显示在顶部导航
                            </label>
                            <div class="table__actions">
                                <button class="btn btn-sm" type="submit">保存</button>
                            </div>
                        </form>

                        @if (! $category->is_default && $category->articles_count === 0)
                            <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" onsubmit="return confirm('删除这个分类？');">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-danger" type="submit">删除分类</button>
                            </form>
                        @endif
                    </div>
                </details>
            @empty
                <p class="muted small" style="margin: 0;">还没有分类。</p>
            @endforelse
        </div>

        <div class="panel panel--paper">
            <div class="panel-head">
                <h2>新建分类</h2>
            </div>
            <form method="POST" action="{{ route('admin.categories.store') }}">
                @csrf
                <div class="form-field">
                    <label for="category-name">名称</label>
                    <input id="category-name" type="text" name="name" required maxlength="80" placeholder="例如：技术">
                </div>
                <div class="form-field">
                    <label for="category-description">描述</label>
                    <textarea id="category-description" name="description" maxlength="500" style="min-height: 80px;" placeholder="这个分类收录什么？"></textarea>
                </div>
                <div class="form-field">
                    <label for="category-position">排序</label>
                    <input id="category-position" type="number" name="position" value="0" min="0" max="9999">
                </div>
                <label class="checkbox-row" style="margin-bottom: 14px;">
                    <input type="checkbox" name="show_in_nav" value="1">
                    显示在顶部导航
                </label>
                <button class="btn btn-primary btn-block" type="submit">创建分类</button>
            </form>
        </div>
    </div>
@endsection