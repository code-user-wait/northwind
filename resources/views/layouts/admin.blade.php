<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', '写作台 · '.config('app.name'))</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    @stack('head')
</head>
<body>
    <a class="skip-link" href="#admin-main">跳到内容</a>

    @php
        $deskUser = auth()->user();
        $pendingComments = \App\Models\Comment::query()
            ->where('status', 'pending')
            ->when(! $deskUser->isAdmin(), fn ($query) => $query->whereHas(
                'article',
                fn ($articleQuery) => $articleQuery->where('author_id', $deskUser->id)
            ))
            ->count();
    @endphp

    <div class="admin-shell">
        <aside class="admin-sidebar">
            <a class="admin-sidebar__brand" href="{{ route('home') }}">
                {{ config('app.name') }} <span>/ desk</span>
            </a>

            <nav class="admin-nav" aria-label="后台导航">
                <span class="admin-nav__label">总览</span>
                <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'is-active' : '' }}">
                    <x-icon name="home" :size="16" /> 仪表盘
                </a>

                <span class="admin-nav__label">内容</span>
                <a href="{{ route('admin.articles.index') }}" class="{{ request()->routeIs('admin.articles.*') ? 'is-active' : '' }}">
                    <x-icon name="pen" :size="16" /> 文章
                </a>
                <a href="{{ route('admin.comments.index') }}" class="{{ request()->routeIs('admin.comments.*') ? 'is-active' : '' }}">
                    <x-icon name="chat" :size="16" /> 评论
                    @if ($pendingComments > 0)
                        <span class="count">{{ $pendingComments }}</span>
                    @endif
                </a>

                @if ($deskUser->isAdmin())
                    <span class="admin-nav__label">组织</span>
                    <a href="{{ route('admin.categories.index') }}" class="{{ request()->routeIs('admin.categories.*') ? 'is-active' : '' }}">
                        <x-icon name="folder" :size="16" /> 分类
                    </a>
                    <a href="{{ route('admin.tags.index') }}" class="{{ request()->routeIs('admin.tags.*') ? 'is-active' : '' }}">
                        <x-icon name="tag" :size="16" /> 标签
                    </a>
                    <a href="{{ route('admin.series.index') }}" class="{{ request()->routeIs('admin.series.*') ? 'is-active' : '' }}">
                        <x-icon name="layers" :size="16" /> 专栏
                    </a>

                    <span class="admin-nav__label">账号</span>
                    <a href="{{ route('admin.users.index') }}" class="{{ request()->routeIs('admin.users.*') ? 'is-active' : '' }}">
                        <x-icon name="user" :size="16" /> 作者
                    </a>
                @endif
            </nav>

            <div class="admin-sidebar__foot">
                <span class="small muted">{{ $deskUser->name }} · {{ $deskUser->displayRole() }}</span>
                <a href="{{ route('admin.account.show') }}">账号设置</a>
                <a href="{{ route('home') }}" target="_blank" rel="noopener">查看站点 <x-icon name="external" :size="13" /></a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="link-button" type="submit">退出登录</button>
                </form>
            </div>
        </aside>

        <section class="admin-main" id="admin-main">
            @if (session('status'))
                <div class="alert alert-success" role="status">{{ session('status') }}</div>
            @endif

            @if (session('error'))
                <div class="alert alert-error" role="alert">{{ session('error') }}</div>
            @endif

            @yield('admin-content')
        </section>
    </div>

    @stack('scripts')
</body>
</html>