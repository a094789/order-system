<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Auth\EnsureUserCanLogIn;
use App\Exceptions\SsoLoginException;
use App\Exceptions\SsoUnitNotAllowedException;
use App\Http\Controllers\Controller;
use App\Models\SsoException;
use App\Models\User;
use App\Support\CyutSso;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CyutSsoController extends Controller
{
    public function redirect(): RedirectResponse
    {
        abort_unless(CyutSso::enabled(), 404);

        return redirect()->away(CyutSso::loginUrl());
    }

    public function callback(Request $request): RedirectResponse
    {
        abort_unless(CyutSso::enabled(), 404);

        try {
            $token = $request->query('token');
            if (! is_string($token) || $token === '') {
                throw new SsoLoginException('學校登入驗證失敗或已逾時，請重新登入。');
            }

            $data = CyutSso::fetchUser($token);
            $user = User::firstWhere('sso_account', SsoException::normalizeAccount($data['UserLoginAccount']));
            if ($user) {
                app(EnsureUserCanLogIn::class)($user);
            }

            $unit = CyutSso::authorize($data);
            $user = $this->saveUser($user, $data, $unit);
        } catch (SsoUnitNotAllowedException $e) {
            if ($e->canApply) {
                SsoRequestController::remember($request, $data, $e->unit);

                return redirect()->route('sso.request.create');
            }

            return redirect()->route('login')->withErrors(['sso' => $e->getMessage()]);
        } catch (SsoLoginException $e) {
            return redirect()->route('login')->withErrors(['sso' => $e->getMessage()]);
        } catch (ValidationException) {
            return redirect()->route('login')->withErrors(['sso' => EnsureUserCanLogIn::DEACTIVATED_MESSAGE]);
        }

        Auth::login($user);

        return redirect()->intended($user->homeUrl());
    }

    /** 第一次登入建立帳號，之後每次登入更新姓名與單位 */
    private function saveUser(?User $user, array $data, ?string $unit): User
    {
        $account = SsoException::normalizeAccount($data['UserLoginAccount']);
        $email = $account.'@cyut.edu.tw';

        // 本地帳號與學校帳號不合併：信箱被本地帳號用掉時不能接手對方的帳號與餘額
        if (User::where('email', $email)->when($user, fn ($q) => $q->whereKeyNot($user->id))->exists()) {
            throw new SsoLoginException("信箱 {$email} 已經被本地帳號使用，請聯絡管理員修改那個帳號的 Email。");
        }

        $user ??= new User([
            'sso_account' => $account,
            'password' => Str::random(64), // 學校帳號不用本機密碼，存入無法得知的隨機值
        ]);
        $user->fill([
            'name' => trim((string) ($data['UserName'] ?? '')) ?: $account,
            'email' => $email,
            'sso_unit' => $unit,
        ])->save();

        return $user->refresh();
    }
}
