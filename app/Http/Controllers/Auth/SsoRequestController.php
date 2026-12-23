<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\SsoException;
use App\Models\SsoRequest;
use App\Models\User;
use App\Support\CyutSso;
use Illuminate\Http\Request;

/**
 * 申請使用：還沒有帳號、也沒有登入，身分是學校驗證後存在 session 的資料，
 * 姓名、帳號、單位一律用這份，不接受表單傳來的值。
 */
class SsoRequestController extends Controller
{
    private const SESSION_KEY = 'sso_applicant';

    private const VALID_MINUTES = 30;

    /** 學校驗證通過後呼叫，記下申請人 */
    public static function remember(Request $request, array $data, ?string $unit): void
    {
        $account = SsoException::normalizeAccount($data['UserLoginAccount']);

        $request->session()->regenerate();
        $request->session()->put(self::SESSION_KEY, [
            'account' => $account,
            'name' => trim((string) ($data['UserName'] ?? '')) ?: $account,
            'unit' => $unit,
            'at' => now()->timestamp,
        ]);
    }

    public function create(Request $request)
    {
        if (! $applicant = $this->applicant($request)) {
            return $this->expired();
        }
        if (SsoException::allows($applicant['account'])) {
            $request->session()->forget(self::SESSION_KEY);

            return redirect()->route('login')->with('status', '申請已核准，請用學校帳號登入。');
        }

        $existing = SsoRequest::firstWhere('account', $applicant['account']);

        return view('pages::auth.sso-request', [
            'applicant' => $applicant,
            // 核准過但後來被移出名單或到期的，可以重新申請
            'existing' => $existing?->status === SsoRequest::APPROVED ? null : $existing,
        ]);
    }

    public function store(Request $request)
    {
        if (! $applicant = $this->applicant($request)) {
            return $this->expired();
        }

        $data = $request->validate(['reason' => 'required|string|max:100'], [
            'reason.required' => '請填寫申請原因。',
            'reason.max' => '申請原因最多 100 字。',
        ]);

        // 停用的帳號不能用申請的方式回來
        if (User::where('sso_account', $applicant['account'])->where('is_active', false)->exists()) {
            $request->session()->forget(self::SESSION_KEY);

            return $this->expired('您的帳號已被停用，請聯絡管理員。');
        }

        if (! SsoException::allows($applicant['account'])) {
            $values = ['name' => $applicant['name'], 'unit' => $applicant['unit'], 'reason' => $data['reason']];
            $row = SsoRequest::createOrFirst(['account' => $applicant['account']], $values);

            // 待審核或已拒絕的保持原樣；只有核准過又失效的才重新送審
            if (! $row->wasRecentlyCreated) {
                SsoRequest::whereKey($row->id)->where('status', SsoRequest::APPROVED)
                    ->update($values + ['status' => SsoRequest::PENDING, 'reviewed_by' => null, 'reviewed_at' => null, 'created_at' => now()]);
            }
        }

        return redirect()->route('sso.request.create');
    }

    /** 離開：清掉申請人資料並登出學校帳號，共用電腦的下一個人才不會沿用 */
    public function leave(Request $request)
    {
        $request->session()->forget(self::SESSION_KEY);

        return CyutSso::enabled() ? redirect()->away(CyutSso::logoutUrl()) : redirect()->route('login');
    }

    private function applicant(Request $request): ?array
    {
        abort_unless(CyutSso::enabled(), 404);
        $applicant = $request->session()->get(self::SESSION_KEY);

        return $applicant && $applicant['at'] >= now()->subMinutes(self::VALID_MINUTES)->timestamp ? $applicant : null;
    }

    private function expired(string $message = '驗證已逾時，請重新用學校帳號登入。')
    {
        return redirect()->route('login')->withErrors(['sso' => $message]);
    }
}
