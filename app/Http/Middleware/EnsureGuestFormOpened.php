<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// お客さんの自己登録：QR（署名付き URL）からフォームを開いた人だけが、確認・登録に進める
// （QR を通らずに確認・登録の URL へ直接送っても、会員は作られない）
class EnsureGuestFormOpened
{
    public const SESSION_KEY = 'guest_form_opened';

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->session()->get(self::SESSION_KEY)) {
            return redirect()->route('register.guest.expired');
        }

        return $next($request);
    }
}
