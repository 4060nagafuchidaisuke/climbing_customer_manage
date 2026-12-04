<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

// ログイン中に管理者が「無効」にしたスタッフは、次の操作でログアウトさせる
class EnsureStaffIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $staff = $request->user();

        if ($staff !== null && ! $staff->is_active) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'staff_code' => 'このアカウントは無効になっています。管理者に確認してください。',
            ]);
        }

        return $next($request);
    }
}
