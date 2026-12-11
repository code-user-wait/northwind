@extends('layouts.admin')

@section('title', '作者 · '.config('app.name'))

@section('admin-content')
    <div class="admin-topbar">
        <div>
            <h1>作者</h1>
            <p>作者可以登录写作台、写自己的文章和上传图片，但看不到别人的稿件，也不能管理分类、标签和专栏。</p>
        </div>
    </div>

    <div class="taxonomy-layout">
        <div class="panel">
            <div class="panel-head">
                <h2>全部账号</h2>
                <span class="small muted">{{ $users->count() }} 个</span>
            </div>

            <table class="table">
                <thead>
                    <tr>
                        <th>姓名</th>
                        <th>邮箱</th>
                        <th>角色</th>
                        <th>状态</th>
                        <th>文章</th>
                        <th>操作</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($users as $user)
                        <tr>
                            <td>
                                {{ $user->name }}
                                @if ($user->id === auth()->id())
                                    <span class="badge badge--muted">你</span>
                                @endif
                            </td>
                            <td class="muted">{{ $user->email }}</td>
                            <td class="muted">{{ $user->displayRole() }}</td>
                            <td>
                                <span class="badge {{ $user->status === 'active' ? 'badge--published' : 'badge--draft' }}">
                                    {{ $user->status === 'active' ? '正常' : '已停用' }}
                                </span>
                            </td>
                            <td class="muted">{{ $user->articles_count }}</td>
                            <td>
                                <div class="table__actions">
                                    @if (! $user->isAdmin() && $user->id !== auth()->id())
                                        <form method="POST" action="{{ route('admin.users.update', $user) }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="{{ $user->status === 'active' ? 'disabled' : 'active' }}">
                                            <button class="link-button" type="submit">
                                                {{ $user->status === 'active' ? '停用' : '恢复' }}
                                            </button>
                                        </form>
                                    @else
                                        <span class="muted">—</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="panel panel--paper">
            <div class="panel-head">
                <h2>邀请作者</h2>
            </div>
            <form method="POST" action="{{ route('admin.users.store') }}">
                @csrf
                <div class="form-field">
                    <label for="author-name">姓名</label>
                    <input id="author-name" type="text" name="name" required maxlength="80" placeholder="例如：林小满">
                </div>
                <div class="form-field">
                    <label for="author-email">邮箱</label>
                    <input id="author-email" type="email" name="email" required maxlength="191" placeholder="writer@example.com">
                </div>
                <div class="form-field">
                    <label for="author-password">初始密码</label>
                    <input id="author-password" type="text" name="password" required minlength="8" maxlength="72" placeholder="至少 8 位">
                </div>
                <p class="small muted" style="margin-top: 0;">
                    创建后请把邮箱和初始密码私下发给对方。目前没有自助改密，需要你这边用
                    <code>php artisan blog:reset-password</code> 处理。
                </p>
                <button class="btn btn-primary btn-block" type="submit">创建作者</button>
            </form>
        </div>
    </div>
@endsection