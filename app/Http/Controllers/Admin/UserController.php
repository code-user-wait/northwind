<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        $users = User::query()
            ->withCount('articles')
            ->orderByRaw("case when role = 'admin' then 0 else 1 end")
            ->orderBy('name')
            ->get();

        return view('admin.users.index', compact('users'));
    }

    public function store(Request $request, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'string', 'email', 'max:191', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:8', 'max:72'],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => 'author',
            'status' => 'active',
        ]);

        $audit->log($request->user(), 'user.created', $user, ['role' => 'author']);

        return back()->with('status', "作者 {$user->name} 已创建，可以把邮箱和初始密码发给他。");
    }

    public function update(Request $request, User $user, AuditLogger $audit): RedirectResponse
    {
        abort_if($user->id === $request->user()->id, 403);

        if ($user->isAdmin()) {
            throw ValidationException::withMessages(['status' => '不能通过这个页面修改其他管理员。']);
        }

        $data = $request->validate([
            'status' => ['required', 'in:active,disabled'],
        ]);

        $user->forceFill(['status' => $data['status']])->save();

        $audit->log($request->user(), 'user.status_changed', $user, ['status' => $data['status']]);

        return back()->with('status', $data['status'] === 'active'
            ? "{$user->name} 已恢复登录。"
            : "{$user->name} 已被停用，无法再登录。");
    }
}