@extends('layouts.app')

@section('title', '登录 · '.config('app.name'))

@section('content')
    <div class="auth-wrap">
        <div class="auth-card">
            <div class="eyebrow">Writer access</div>
            <h1>回到写作台</h1>
            <p class="lede">登录后可以写草稿、预览，并把文章发布到站点。</p>

            @if ($errors->any())
                <div class="alert alert-error" role="alert">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('login.store') }}">
                @csrf
                <div class="form-field">
                    <label for="email">邮箱</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
                </div>

                <div class="form-field">
                    <label for="password">密码</label>
                    <input id="password" type="password" name="password" required autocomplete="current-password">
                </div>

                <div class="checkbox-row" style="margin-bottom: 20px;">
                    <input id="remember" type="checkbox" name="remember" value="1">
                    <label for="remember">记住这台设备</label>
                </div>

                <button class="btn btn-primary" type="submit" style="width: 100%;">登录</button>
            </form>
        </div>
    </div>
@endsection