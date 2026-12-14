<?php

namespace App\Http\Middleware;

use App\Actions\Auth\EnsureUserCanLogIn;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * 每個請求都確認帳號仍可使用；被停用的帳號會立即登出。
 */
class CheckActive
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check() && ! Auth::user()->canLogIn()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->withErrors(['email' => EnsureUserCanLogIn::DEACTIVATED_MESSAGE]);
        }

        return $next($request);
    }
}
