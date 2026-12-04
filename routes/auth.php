<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\PasswordController;
use Illuminate\Support\Facades\Route;

// スタッフのログインだけを置く。
// アカウント作成（/register）・パスワード再設定メール・メール確認は使わない（Breeze の初期ルートは削除済み）。
//   スタッフの追加は管理者がスタッフ管理画面で行い、パスワードを忘れたときも管理者がスタッフ管理画面で直す。
Route::middleware('guest')->group(function () {
    Route::get('login', [AuthenticatedSessionController::class, 'create'])
        ->name('login');

    Route::post('login', [AuthenticatedSessionController::class, 'store']);
});

Route::middleware('auth')->group(function () {
    // プロフィール画面から自分のパスワードを変える
    Route::put('password', [PasswordController::class, 'update'])->name('password.update');

    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])
        ->name('logout');
});
