<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function show(Request $request): View
    {
        return view('admin.account', [
            'user' => $request->user(),
        ]);
    }

    public function updatePassword(Request $request, AuditLogger $audit): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'string', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'max:72', 'confirmed', 'different:current_password'],
        ], [
            'current_password.current_password' => '当前密码不正确。',
            'password.different' => '新密码不能和当前密码相同。',
            'password.confirmed' => '两次输入的新密码不一致。',
        ]);

        $user = $request->user();

        // The model casts `password` as hashed, so the plaintext is safe to pass.
        $user->forceFill(['password' => (string) $request->input('password')])->save();

        $audit->log($user, 'user.password_changed', $user);

        // Rotate the session identifier after a credential change.
        $request->session()->regenerate();

        return back()->with('status', '密码已更新，下次登录请使用新密码。');
    }
}