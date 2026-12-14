<?php

namespace App\Actions\Auth;

use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * 判斷使用者是否允許登入的唯一入口。
 *
 * 所有登入方式（Fortify 密碼登入、未來的 OpenID / Socialite 回呼）
 * 在呼叫 Auth::login() 之前都必須先經過這裡，避免某種登入方式繞過檢查。
 */
class EnsureUserCanLogIn
{
    public const DEACTIVATED_MESSAGE = '您的帳號已被停用，請聯絡管理員。';

    /**
     * @throws ValidationException
     */
    public function __invoke(User $user): void
    {
        if (! $user->canLogIn()) {
            throw ValidationException::withMessages([
                'email' => self::DEACTIVATED_MESSAGE,
            ]);
        }
    }
}
