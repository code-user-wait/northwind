@extends('layouts.app')

@section('title', config('app.name').' · 写清楚，慢慢发')

@section('content')
    @if ($featured)
        @php
            $featuredVersion = $featured->publishedVersion;
            $featuredCategory = $featured->categories->first(fn ($category) => (bool) $category->pivot->is_primary)
                ?? $featured->categories->first();
            $featuredUrl = url('/'.$featured->canonical_path);
        @endphp

        <section class="container hero">
            <div>
                <div class="eyebrow">The latest · {{ $featuredCategory?->name ?? 'Journal' }}</div>
                <h1>{{ $featuredVersion->title }}</h1>
                <p class="hero__lede">
                    {{ $featuredVersion->excerpt ?: \Illuminate\Support\Str::limit(strip_tags($featuredVersion->body_html), 150) }}
                </p>
                <div class="hero__meta">
                    <span>{{ $featured->author?->name ?? '编辑部' }}</span>
                    <span class="meta-dot" aria-hidden="true"></span>
                    <time datetime="{{ $featured->published_at?->toAtomString() }}">
                        {{ $featured->published_at?->timezone(config('blog.timezone'))->format('Y 年 n 月 j 日') }}
                    </time>
                    <span class="meta-dot" aria-hidden="true"></span>
                    <span>{{ $featured->readingMinutes() }} 分钟阅读</span>
                </div>
                <div class="hero__actions">
                    <a class="btn btn-primary" href="{{ $featuredUrl }}">
                        阅读这篇文章 <x-icon name="arrow-right" :size="15" />
                    </a>
                    @if ($featured->series)
                        <a class="btn btn-ghost" href="{{ route('series.show', $featured->series) }}">
                            <x-icon name="layers" :size="15" /> {{ $featured->series->name }}
                        </a>
                    @endif
                </div>
            </div>

            <div class="hero__cover">
                <a href="{{ $featuredUrl }}" tabindex="-1" aria-hidden="true">
                    <x-cover :article="$featured" :version="$featuredVersion" :category="$featuredCategory" :hero="true" />
                </a>
            </div>
        </section>
    @endif

    <section class="container section">
        <div class="section-head">
            <div>
                <div class="eyebrow">Latest notes</div>
                <h2>最近更新</h2>
                <p>从技术笔记到写作方法，按自己的节奏发布。</p>
            </div>
            <div class="section-head__side">{{ $articles->total() + ($featured ? 1 : 0) }} 篇公开文章</div>
        </div>

        @if ($articles->count())
            <div class="post-grid">
                @foreach ($articles as $article)
                    @include('public.partials.card', ['article' => $article])
                @endforeach
            </div>

            @include('public.partials.pager', ['paginator' => $articles])
        @else
            <div class="empty-state">
                <h2>还没有更多文章</h2>
                <p>发布第一篇之后，这里会自动出现。</p>
            </div>
        @endif
    </section>

    @if ($seriesList->isNotEmpty())
        <section class="series-band">
            <div class="container">
                <div class="section-head">
                    <div>
                        <div class="eyebrow">Read in order</div>
                        <h2>专栏</h2>
                        <p>一套可以按顺序读下去的内容。</p>
                    </div>
                    <div class="section-head__side">{{ $seriesList->count() }} 个专栏</div>
                </div>

                <div class="series-grid">
                    @foreach ($seriesList as $series)
                        @php($firstArticle = $series->publishedArticles->first())
                        <article class="series-card">
                            <span class="series-card__number">Series · {{ str_pad((string) $series->position, 2, '0', STR_PAD_LEFT) }}</span>
                            <h3><a href="{{ route('series.show', $series) }}">{{ $series->name }}</a></h3>
                            <p>{{ $series->description ?: '一个正在更新的专栏。' }}</p>
                            <div class="series-card__meta">
                                <span>{{ $series->publishedArticles->count() }} 篇</span>
                                @if ($firstArticle)
                                    <span>{{ $firstArticle->publishedVersion?->title }}</span>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @if ($categories->isNotEmpty())
        <section class="container section section--tight">
            <div class="section-head">
                <div>
                    <div class="eyebrow">Browse by theme</div>
                    <h2>主题</h2>
                </div>
                <a class="text-link" href="{{ route('search') }}">搜索全部 <x-icon name="arrow-right" :size="14" /></a>
            </div>

            <div class="chip-row">
                @foreach ($categories as $category)
                    <a class="chip" href="{{ route('category.show', $category) }}">
                        <x-icon name="folder" :size="14" /> {{ $category->name }}
                    </a>
                @endforeach
            </div>
        </section>
    @endif
@endsection