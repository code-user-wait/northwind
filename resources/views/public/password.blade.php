@extends('layouts.app')

@section('title', '密码保护 · '.$article->publishedVersion?->title)
@section('description', '这篇文章需要密码才能阅读。')

@push('head')
    <meta name="robots" content="noindex, nofollow">
@endpush

@section('content')
    <div class="auth-wrap">
        <div class="auth-card">
            <div class="eyebrow">Protected article</div>
            <h1>这篇文章需要密码</h1>
            <p class="lede">{{ $article->publishedVersion?->title }}</p>

            @if ($errors->any())
                <div class="alert alert-error" role="alert">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('article.unlock', $article) }}">
                @csrf
                <div class="form-field">
                    <label for="article-password">访问密码</label>
                    <input id="article-password" type="password" name="password" required autofocus autocomplete="current-password">
                </div>
                <button class="btn btn-primary btn-block" type="submit">解锁阅读</button>
            </form>

            <p class="hint" style="margin-top: 18px;">密码由作者设置。密码保护不是内容加密，站点管理员仍可访问数据库中的内容。</p>
            <p class="small muted" style="margin-top: 18px;"><a class="text-link" href="{{ route('home') }}">← 返回首页</a></p>
        </div>
    </div>
@endsection
