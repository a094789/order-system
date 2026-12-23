<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** 密碼與兩步驟驗證只給本地帳號用；學校帳號沒有本機密碼，會卡在確認密碼，直接帶到外觀設定 */
class LocalAccountOnly
{
    public function handle(Request $request, Closure $next): Response
    {
        return $request->user()?->isSso() ? redirect()->route('appearance.edit') : $next($request);
    }
}
