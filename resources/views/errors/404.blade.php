@extends('layouts.app')

@section('title', '页面不存在 · '.config('app.name'))

@section('content')
    <div class="empty-state" style="margin-top: 48px;">
        <div class="eyebrow">404</div>
        <h1 style="font-family: var(--serif); margin: 0 0 8px;">这一页不在。</h1>
        <p>链接可能已经失效，或者文章还没有公开。</p>
        <p><a class="read-more" href="{{ route('home') }}">← 返回首页</a></p>
    </div>
@endsection