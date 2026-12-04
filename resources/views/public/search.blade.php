@extends('layouts.app')

@section('title', ($query ? '搜索“'.$query.'”' : '搜索').' · '.config('app.name'))

@section('content')
    <header class="container archive-head">
        <div>
            <div class="eyebrow">Search</div>
            <h1>{{ $query ? '搜索“'.$query.'”' : '搜索文章' }}</h1>
            <p>只搜索已经公开的版本。草稿和预约内容不会出现在这里。</p>
        </div>
        <div class="archive-count">{{ $query ? $articles->total().' 个结果' : '输入关键词' }}</div>
    </header>

    <section class="container section section--tight">
        <form class="search-page-form" method="GET" action="{{ route('search') }}" role="search">
            <label class="sr-only" for="search-page-input">搜索文章</label>
            <x-icon name="search" :size="18" />
            <input id="search-page-input" type="search" name="q" value="{{ $query }}" placeholder="输入标题、摘要或正文关键词…" autofocus>
            <button class="btn btn-primary" type="submit">搜索</button>
        </form>

        @if ($query === '')
            <div class="empty-state" style="margin-top: 24px;">
                <h2>从一个关键词开始</h2>
                <p>比如 “Laravel”、“写作” 或 “设计”。</p>
            </div>
        @elseif ($articles->count())
            <div class="post-grid" style="margin-top: 30px;">
                @foreach ($articles as $article)
                    @include('public.partials.card', ['article' => $article])
                @endforeach
            </div>

            @include('public.partials.pager', ['paginator' => $articles])
        @else
            <div class="empty-state" style="margin-top: 24px;">
                <h2>没有找到相关文章</h2>
                <p>试试更短的关键词，或者浏览分类。</p>
                <p><a class="text-link" href="{{ route('home') }}">返回首页 <x-icon name="arrow-right" :size="14" /></a></p>
            </div>
        @endif
    </section>
@endsection

@push('head')
    <style>
        .search-page-form {
            display: flex;
            align-items: center;
            gap: 12px;
            border-bottom: 1px solid var(--line-strong);
            padding: 0 0 12px;
            color: var(--muted);
        }
        .search-page-form input {
            flex: 1;
            min-width: 0;
            border: 0;
            background: transparent;
            color: var(--ink);
            font-family: var(--font-display);
            font-size: clamp(1.4rem, 3vw, 2.2rem);
            outline: 0;
        }
        .search-page-form input::placeholder { color: var(--faint); }
    </style>
@endpush