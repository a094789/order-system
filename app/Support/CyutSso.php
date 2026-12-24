<?php

namespace App\Support;

use App\Exceptions\SsoLoginException;
use App\Exceptions\SsoUnitNotAllowedException;
use App\Models\SsoException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * 朝陽科技大學單一登入（auth2.cyut.edu.tw），流程和短網址系統相同：
 * 導向 cyApp/{應用程式名稱} → 學校驗證 → 帶 token 回到 /auth/callback → 用 token 取得使用者資料。
 */
class CyutSso
{
    private const STUDENT_ROLES = ['Students', 'CollegeStudents', 'all_dstudent'];

    /** .env 填好應用程式名稱與 GUID 才啟用 */
    public static function enabled(): bool
    {
        return filled(config('services.cyut.app_name')) && filled(config('services.cyut.guid'));
    }

    public static function loginUrl(): string
    {
        return self::url('cyApp/'.rawurlencode(config('services.cyut.app_name')));
    }

    public static function logoutUrl(): string
    {
        return self::url('User/LogOff/?returnLogoffUrl='.urlencode(config('app.url')));
    }

    /**
     * 用 token 向學校取得使用者資料。
     * 網址含有 GUID 與 token，失敗時只記錄狀態，不能把例外或網址寫進紀錄。
     *
     * @throws SsoLoginException
     */
    public static function fetchUser(string $token): array
    {
        try {
            $response = Http::acceptJson()->connectTimeout(5)->timeout(10)
                ->get(self::url('getUserInfo/'.rawurlencode(config('services.cyut.guid')).'/'.rawurlencode($token)));
        } catch (ConnectionException) {
            Log::warning('SSO 連線失敗');
            throw new SsoLoginException('暫時無法連線到學校登入系統，請稍後再試。');
        }

        $data = $response->successful() ? $response->json() : null;

        if (! is_array($data) || blank($data['UserLoginAccount'] ?? null)) {
            Log::warning('SSO 沒有回傳使用者資料', ['status' => $response->status()]);
            throw new SsoLoginException('學校登入驗證失敗或已逾時，請重新登入。');
        }

        return $data;
    }

    /**
     * 檢查能不能使用本系統：例外名單優先；其他人必須是教職員，且一級單位（ColNo）符合設定。
     * 二級單位（DepNo，例如 AW4）不參與判斷。
     *
     * 不符合的人（其他單位、學生）可以申請使用。
     *
     * @return string|null 所屬單位名稱；學生會標示「學生」
     *
     * @throws SsoLoginException
     */
    public static function authorize(array $data): ?string
    {
        $employees = collect($data['Employees'] ?? [])->filter(fn ($e) => is_array($e));
        $allowed = $employees->first(fn (array $e) => in_array(self::code($e['ColNo'] ?? ''), self::allowedUnits(), true));
        $isStudent = collect($data['Roles'] ?? [])->intersect(self::STUDENT_ROLES)->isNotEmpty();
        $unit = self::unitName($allowed ?? $employees->first() ?? []);
        if ($isStudent) {
            $unit = $unit === null ? '學生' : '學生・'.$unit;
        }

        if (SsoException::allows($data['UserLoginAccount'])) {
            return $unit;
        }

        if ($allowed === null || $isStudent) {
            // 記下單位代碼，有人反應不能登入時可以查原因
            Log::info('SSO 登入被拒：不在允許的單位', [
                'account' => $data['UserLoginAccount'],
                'student' => $isStudent,
                'units' => $employees->map(fn (array $e) => ($e['ColNo'] ?? '?').'/'.($e['DepNo'] ?? '?'))->values()->all(),
            ]);
            throw new SsoUnitNotAllowedException($unit);
        }

        return $unit;
    }

    /** @return list<string> */
    private static function allowedUnits(): array
    {
        return array_values(array_filter(array_map(self::code(...), explode(',', (string) config('services.cyut.allowed_units')))));
    }

    private static function code(mixed $value): string
    {
        return strtoupper(trim((string) $value));
    }

    private static function unitName(array $employee): ?string
    {
        return collect([$employee['ColName'] ?? null, $employee['DepName'] ?? null])
            ->map(fn ($name) => trim((string) $name))->filter()->unique()->implode('・') ?: null;
    }

    private static function url(string $path): string
    {
        return rtrim(config('services.cyut.url'), '/').'/'.$path;
    }
}
