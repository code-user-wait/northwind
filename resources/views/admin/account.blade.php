@extends('layouts.admin')

@section('title', '账号设置 · '.config('app.name'))

@section('admin-content')
    <div class="admin-topbar">
        <div>
            <h1>账号设置</h1>
            <p>修改你自己的登录密码。管理员不会看到你的密码，也不会收到明文。</p>
        </div>
    </div>

    <div class="admin-grid">
        <div class="panel">
            <div class="panel-head">
                <h2>账号信息</h2>
            </div>

            <dl class="account-meta">
                <div>
                    <dt>姓名</dt>
                    <dd>{{ $user->name }}</dd>
                </div>
                <div>
                    <dt>邮箱（登录名）</dt>
                    <dd>{{ $user->email }}</dd>
                </div>
                <div>
                    <dt>角色</dt>
                    <dd>{{ $user->displayRole() }}</dd>
                </div>
                <div>
                    <dt>上次登录</dt>
                    <dd>
                        {{ $user->last_login_at?->timezone(config('blog.timezone'))->format('Y-m-d H:i') ?? '—' }}
                    </dd>
                </div>
            </dl>

            <p class="small muted" style="margin: 14px 0 0;">
                需要修改姓名或邮箱的话，目前只能由管理员在数据库或命令行处理。
            </p>
        </div>

        <div class="panel panel--paper">
            <div class="panel-head">
                <h2>修改密码</h2>
            </div>

            <form method="POST" action="{{ route('admin.account.password') }}">
                @csrf
                @method('PATCH')

                <div class="form-field">
                    <label for="current_password">当前密码</label>
                    <input id="current_password" type="password" name="current_password" required autocomplete="current-password">
                    @error('current_password')
                        <p class="form-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="form-field">
                    <label for="password">新密码</label>
                    <input id="password" type="password" name="password" required minlength="8" maxlength="72" autocomplete="new-password">
                    <p class="small muted" style="margin: 6px 0 0;">至少 8 位，不能和当前密码相同。</p>
                    @error('password')
                        <p class="form-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="form-field">
                    <label for="password_confirmation">再输一次新密码</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" required minlength="8" maxlength="72" autocomplete="new-password">
                </div>

                <button class="btn btn-primary btn-block" type="submit">更新密码</button>
            </form>
        </div>
    </div>
@endsection