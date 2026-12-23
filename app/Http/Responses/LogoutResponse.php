<?php

namespace App\Http\Responses;

use App\Support\CyutSso;
use Illuminate\Http\JsonResponse;
use Laravel\Fortify\Contracts\LogoutResponse as LogoutResponseContract;
use Symfony\Component\HttpFoundation\Response;

/**
 * 學校帳號登出時一併登出學校 SSO，否則在共用電腦上按一下就會再登入。
 * 是不是學校帳號由 Logout 事件記在 request（見 AppServiceProvider），因為這時已經登出。
 */
class LogoutResponse implements LogoutResponseContract
{
    public function toResponse($request): Response
    {
        if ($request->wantsJson()) {
            return new JsonResponse('', 204);
        }

        return $request->attributes->get('sso_logout') && CyutSso::enabled()
            ? redirect()->away(CyutSso::logoutUrl())
            : redirect('/');
    }
}
