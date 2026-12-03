<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

// スタッフ自身のプロフィール画面。ここで変えられるのはパスワードだけ（保存は Auth\PasswordController）。
// 名前・メールは管理者がスタッフ管理画面で直す。アカウントの削除もスタッフ管理画面だけで行う
class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }
}
