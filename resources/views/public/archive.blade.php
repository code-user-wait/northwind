@extends('layouts.app')

@section('title', $title.' · '.config('app.name'))
@section('description', $description)

@section('content')
    <header class="container archive-head">
        <div>
            <div class="eyebrow">
                @if ($type === 'series')
                    Series
                @elseif ($type === 'tag')
                    Tag
                @else
                    Category
                @endif
            </div>
            <h1>{{ $title }}</h1>
            <p>{{ $description }}</p>
        </div>
        <div class="archive-count">{{ $articles->total() }} 篇文章</div>
    </header>

    <section class="container section section--tight">
        @if ($articles->count())
            @if ($type === 'series')
                <ol class="series-index-list">
                    @foreach ($articles as $article)
                        @php
                            $version = $article->publishedVersion;
                            $index = ($articles->currentPage() - 1) * $articles->perPage() + $loop->iteration;
                        @endphp
                        <li class="series-index-item">
                            <span class="series-index-item__number">{{ str_pad((string) $index, 2, '0', STR_PAD_LEFT) }}</span>
                            <a href="{{ url('/'.$article->canonical_path) }}" tabindex="-1" aria-hidden="true">
                                <x-cover :article="$article" :version="$version" />
                            </a>
                            <div>
                                <h2><a href="{{ url('/'.$article->canonical_path) }}">{{ $version->title }}</a></h2>
                                <p>{{ $version->excerpt ?: \Illuminate\Support\Str::limit(strip_tags($version->body_html), 140) }}</p>
                            </div>
                            <div class="series-index-item__meta">
                                {{ $article->readingMinutes() }} 分钟
                            </div>
                        </li>
                    @endforeach
                </ol>
            @else
                <div class="post-grid">
                    @foreach ($articles as $article)
                        @include('public.partials.card', ['article' => $article])
                    @endforeach
                </div>
            @endif

            @include('public.partials.pager', ['paginator' => $articles])
        @else
            <div class="empty-state">
                <h2>这里还没有文章</h2>
                <p>换个分类，或者回到首页看看。</p>
                <p><a class="text-link" href="{{ route('home') }}">返回首页 <x-icon name="arrow-right" :size="14" /></a></p>
            </div>
        @endif
    </section>
@endsection