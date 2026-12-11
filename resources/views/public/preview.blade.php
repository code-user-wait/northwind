@extends('layouts.preview')

@section('title', '预览 · '.($title ?: '无标题草稿'))

@push('head')
    <meta name="robots" content="noindex, nofollow">
    <meta name="referrer" content="no-referrer">
@endpush

@section('content')
    <div class="container">
        <div class="alert" style="border-color: #ead49a; background: #fbf4df; color: #72561a; margin-bottom: 24px;">
            <strong>预览链接</strong> · 这是未发布的内容，读者看不到。
            链接在 {{ $expiresAt->timezone(config('blog.timezone'))->format('Y-m-d H:i') }} 前有效，作者可随时撤销。
        </div>

        <article>
            <header class="article-hero" style="padding-top: 0;">
                <div>
                    <div class="eyebrow">{{ $label }}</div>
                    <h1>{{ $title ?: '（无标题）' }}</h1>
                    @if ($excerpt)
                        <p class="article-hero__dek">{{ $excerpt }}</p>
                    @endif
                    <div class="article-meta">
                        <span>By <strong>{{ $article->author?->name ?? '编辑部' }}</strong></span>
                        <span class="meta-dot" aria-hidden="true"></span>
                        <span>尚未发布</span>
                    </div>
                </div>

                <x-cover :article="$article" :version="$version" :hero="true" />
            </header>

            <div class="article-shell" style="grid-template-columns: minmax(0, 740px);">
                <div class="article-body">
                    @if (trim($content['html']) === '')
                        <p class="muted">正文还是空的。</p>
                    @else
                        {!! $content['html'] !!}
                    @endif
                </div>
            </div>
        </article>
    </div>
@endsection
