@extends('layouts.preview')

@section('title', '预览 · '.($draft->title ?: '无标题草稿'))

@push('head')
    <meta name="robots" content="noindex, nofollow">
@endpush

@section('content')
    <div class="container">
        <div class="alert" style="border-color: #ead49a; background: #fbf4df; color: #72561a; margin-bottom: 24px;">
            <strong>预览</strong> · 这是草稿，未公开。发布后读者才会看到。
        </div>

        <article>
            <header class="article-hero" style="padding-top: 0;">
                <div>
                    <div class="eyebrow">Draft preview · 修订 {{ $draft->revision }}</div>
                    <h1>{{ $draft->title ?: '（无标题）' }}</h1>
                    @if ($draft->excerpt)
                        <p class="article-hero__dek">{{ $draft->excerpt }}</p>
                    @endif
                    <div class="article-meta">
                        <span>By <strong>{{ $article->author?->name ?? '编辑部' }}</strong></span>
                        <span class="meta-dot" aria-hidden="true"></span>
                        <span>尚未发布</span>
                    </div>
                </div>

                <x-cover :article="$article" :version="$draft" :hero="true" />
            </header>

            <div class="article-shell" style="grid-template-columns: minmax(0, 740px);">
                <div class="article-body">
                    @if (trim($html) === '')
                        <p class="muted">正文还是空的。</p>
                    @else
                        {!! $html !!}
                    @endif

                    <div class="article-foot" style="font-family: var(--font-sans);">
                        <a class="text-link" href="{{ route('admin.articles.edit', $article) }}">
                            <x-icon name="arrow-left" :size="14" /> 回到编辑
                        </a>
                    </div>
                </div>
            </div>
        </article>
    </div>
@endsection