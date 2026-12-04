<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', config('app.name'))</title>
    <meta name="description" content="@yield('description', '一个面向个人作者和小型内容团队的博客。')">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    <link rel="alternate" type="application/rss+xml" title="{{ config('app.name') }} RSS" href="{{ route('feed') }}">
    @stack('head')
</head>
<body>
    <a class="skip-link" href="#main">跳到正文</a>

    <header class="site-header">
        <div class="container site-header__inner">
            <a class="brand" href="{{ route('home') }}" aria-label="{{ config('app.name') }} 首页">
                <span class="brand__name">{{ config('app.name') }}</span>
                <span class="brand__mark">Journal · 2026</span>
            </a>

            <nav class="site-nav" aria-label="主导航">
                @foreach ($navCategories ?? collect() as $navCategory)
                    <a href="{{ route('category.show', $navCategory) }}">{{ $navCategory->name }}</a>
                @endforeach
                <a href="{{ route('search') }}">搜索</a>
                <span class="nav-divider" aria-hidden="true"></span>
                <a href="{{ route('feed') }}">RSS</a>
            </nav>

            <div class="header-actions">
                <form class="search-form" method="GET" action="{{ route('search') }}" role="search">
                    <x-icon name="search" :size="15" />
                    <label class="sr-only" for="header-search">搜索文章</label>
                    <input id="header-search" type="search" name="q" value="{{ request('q') }}" placeholder="搜索文章…" autocomplete="off">
                </form>

                @auth
                    <a class="icon-button" href="{{ route('admin.dashboard') }}" aria-label="进入写作台" title="写作台">
                        <x-icon name="pen" :size="17" />
                    </a>
                @else
                    <a class="icon-button" href="{{ route('login') }}" aria-label="登录" title="登录">
                        <x-icon name="user" :size="17" />
                    </a>
                @endauth

                <details class="mobile-menu">
                    <summary class="icon-button" aria-label="打开菜单">
                        <x-icon name="menu" :size="18" />
                    </summary>
                    <div class="mobile-menu__panel">
                        @foreach ($navCategories ?? collect() as $navCategory)
                            <a href="{{ route('category.show', $navCategory) }}">{{ $navCategory->name }}</a>
                        @endforeach
                        <a href="{{ route('search') }}">搜索</a>
                        <a href="{{ route('feed') }}">RSS</a>
                        @auth
                            <a href="{{ route('admin.dashboard') }}">写作台</a>
                        @else
                            <a href="{{ route('login') }}">登录</a>
                        @endauth
                    </div>
                </details>
            </div>
        </div>
    </header>

    <main id="main">
        @if (session('status'))
            <div class="container" style="padding-top: 18px;">
                <div class="alert alert-success" role="status">{{ session('status') }}</div>
            </div>
        @endif

        @if (session('error'))
            <div class="container" style="padding-top: 18px;">
                <div class="alert alert-error" role="alert">{{ session('error') }}</div>
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="site-footer">
        <div class="container footer-grid">
            <div>
                <div class="footer-brand">{{ config('app.name') }}</div>
                <p style="max-width: 42ch; margin: 8px 0 0;">写清楚，慢慢发。一个把线上版本和工作草稿分开保存的博客。</p>
            </div>
            <div class="footer-links" aria-label="页脚导航">
                <a href="{{ route('home') }}">首页</a>
                <a href="{{ route('search') }}">搜索</a>
                <a href="{{ route('feed') }}">RSS</a>
                <a href="{{ route('sitemap') }}">Sitemap</a>
                @auth
                    <a href="{{ route('admin.dashboard') }}">写作台</a>
                @endauth
            </div>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>