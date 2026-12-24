<?php

namespace App\Support;

use App\Models\ActivityLog;
use App\Models\WalletTransaction;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * 操作紀錄的文字：把資料庫欄位與代碼轉成看得懂的中文。
 * 寫入時（ActivityLog::record）與顯示時（forDisplay）共用；舊紀錄不改資料，只在顯示時轉換。
 */
class ActivityText
{
    private const FIELDS = [
        '*' => [
            'name' => '名稱', 'description' => '說明', 'phone' => '電話', 'price' => '價格', 'type' => '種類', 'category' => '分類',
            'closed_days' => '公休日', 'sugar_options' => '甜度選項', 'ice_options' => '冰塊選項',
            'date' => '用餐日', 'order_start_date' => '開放日期', 'order_start' => '開放時間',
            'order_deadline_date' => '截止日期', 'order_deadline' => '截止時間',
            'total_amount' => '金額', 'note' => '備註', 'expires_on' => '到期日', 'reason' => '申請原因',
            'email' => 'Email', 'role' => '角色', 'sso_account' => '學校帳號', 'sso_unit' => '單位',
        ],
        'User' => ['name' => '姓名'],
        'SsoException' => ['note' => '原因'],
    ];

    private const VALUES = [
        'role' => ['admin' => '管理員', 'user' => '一般用戶'],
        'type' => ['food' => '餐點', 'drink' => '飲料', 'topping' => '加價配料'],
    ];

    /** 機密欄位：只記「有沒有」，不記內容 */
    public const SECRETS = ['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'];

    private const WEEKDAYS = ['日', '一', '二', '三', '四', '五', '六'];

    /**
     * 修改內容，例如「金額 $165 → $110、已停用」。
     *
     * @param  array<string, array{old: mixed, new: mixed}>  $changes
     */
    public static function changes(string $type, array $changes): string
    {
        $parts = [];
        foreach ($changes as $field => $change) {
            [$old, $new] = [$change['old'] ?? null, $change['new'] ?? null];
            $parts[] = match (true) {
                $field === 'is_active' => $new ? '改為啟用' : '改為停用',
                $field === 'image_path' => blank($old) ? '新增圖片' : (blank($new) ? '移除圖片' : '更換圖片'),
                $field === 'paid_amount' => $new === null ? '取消已收款' : '已收款 '.self::money($new),
                $field === 'pay_separately' => $new ? '改為另外支付' : '改為從錢包扣款',
                $field === 'deleted_at' => $new === null ? '還原' : null,
                $field === 'two_factor_confirmed_at' => $new === null ? '關閉兩步驟驗證' : '開啟兩步驟驗證',
                $field === 'two_factor_secret' => array_key_exists('two_factor_confirmed_at', $changes) ? null : (blank($new) ? '關閉兩步驟驗證' : '開始設定兩步驟驗證'),
                $field === 'two_factor_recovery_codes' => array_key_exists('two_factor_secret', $changes) ? null : '更換兩步驟驗證的備用碼',
                default => self::fieldChange($type, $field, $old, $new),
            };
        }

        return implode('、', array_unique(array_filter($parts)));
    }

    /** 點餐：「取消點餐：五桐號WooTEA（12/24 用餐）$205」；$owner 只在操作的人不是本人時帶入 */
    public static function order(string $action, ?string $place, ?string $amount, array $changes = [], ?string $owner = null): string
    {
        $status = $changes['status']['new'] ?? null;
        $verb = match (true) {
            $status === 'cancelled' => '取消點餐',
            $action === 'create' => '點餐',
            $action === 'delete' => '刪除點餐',
            array_keys($changes) === ['paid_amount'] => '收款',
            default => '修改點餐',
        };
        unset($changes['status']);
        $detail = self::changes('Order', $changes);

        return $verb.'：'.($owner ? $owner.'的 ' : '').$place
            // 金額有改時，明細裡已經有前後金額
            .($amount !== null && ! isset($changes['total_amount']) ? ' '.self::money($amount) : '')
            .($detail === '' ? '' : '，'.$detail);
    }

    /** 錢包：「小明的錢包 −$40，訂餐扣款：五桐號WooTEA（12/24）」 */
    public static function wallet(?string $owner, string|float $amount, ?string $note): string
    {
        return ($owner ? $owner.'的錢包 ' : '錢包 ').((float) $amount < 0 ? '−' : '+').self::money(abs((float) $amount)).(blank($note) ? '' : '，'.$note);
    }

    public static function place(?string $restaurant, ?string $date): string
    {
        return ($restaurant ?? '（已刪除的餐廳）').($date ? '（'.$date.' 用餐）' : '');
    }

    /**
     * 一頁紀錄要顯示的文字與標籤，key 是紀錄 id。
     *
     * @param  iterable<ActivityLog>  $logs
     * @return Collection<int, array{label: string, tone: string, text: string}>
     */
    public static function forDisplay(iterable $logs): Collection
    {
        $logs = collect($logs);
        // 舊的錢包紀錄沒寫是誰的錢包，用交易編號查
        $owners = WalletTransaction::with('user:id,name')
            ->whereIn('id', $logs->where('subject_type', 'WalletTransaction')->pluck('subject_id'))
            ->get()->mapWithKeys(fn ($t) => [$t->id => $t->user?->name]);

        return $logs->mapWithKeys(function (ActivityLog $log) use ($owners) {
            $text = self::readable($log, $owners->get($log->subject_id));
            [$label, $tone] = match (true) {
                $log->subject_type === 'WalletTransaction' => ['錢包', ''],
                $log->subject_type === 'Order' && str_starts_with($text, '取消點餐') => ['取消', 'is-stop'],
                $log->action === 'create' => ['新增', 'is-go'],
                $log->action === 'update' => ['修改', 'is-tint'],
                default => ['刪除', 'is-stop'],
            };

            return [$log->id => compact('label', 'tone', 'text')];
        });
    }

    /** 舊格式轉成現在的寫法；新格式原樣傳回 */
    private static function readable(ActivityLog $log, ?string $walletOwner): string
    {
        $text = (string) $log->description;
        $changes = $log->properties ?? [];

        if ($log->subject_type === 'Order' && preg_match('/^\S{2}(?:點餐|訂單)：#[\d?]+（(?:NT)?\$([\d,]+)）(?:（(.+) (\d\d\/\d\d)）)?/u', $text, $m)) {
            return self::order($log->action, self::place($m[2] ?? null, $m[3] ?? null), str_replace(',', '', $m[1]), $changes);
        }
        if ($log->subject_type === 'WalletTransaction' && preg_match('/^新增錢包交易：(?:NT)?\$([+-]?[\d,]+)(?:（(.*)）)?$/us', $text, $m)) {
            return self::wallet($walletOwner, str_replace(',', '', $m[1]), $m[2] ?? null);
        }
        if ($log->subject_type === 'DailySchedule') {
            $text = str_replace('每日排程', '訂單', $text);
        }
        // 「…（is_active: 是 → 否）」
        if ($log->action === 'update' && $changes && preg_match('/^(.*?)（[a-z_]+: /us', $text, $m)) {
            $detail = self::changes((string) $log->subject_type, $changes);

            return $m[1].($detail === '' ? '' : '，'.$detail);
        }

        return $text;
    }

    private static function fieldChange(string $type, string $field, mixed $old, mixed $new): string
    {
        $label = self::FIELDS[$type][$field] ?? self::FIELDS['*'][$field] ?? '其他資料';
        if ($label === '其他資料') {
            return $label;
        }
        [$from, $to] = [self::value($field, $old), self::value($field, $new)];

        return match (true) {
            $from === $to => '', // 例如 10:00 與 10:00:00
            $from === '' => "{$label}設為「{$to}」",
            $to === '' => "清除{$label}（原本「{$from}」）",
            default => "{$label} {$from} → {$to}",
        };
    }

    private static function value(string $field, mixed $value): string
    {
        // 空陣列有意義：沒有公休日、甜度冰塊由店家固定
        if ($value === []) {
            return $field === 'closed_days' ? '無' : '店家固定';
        }
        if ($field === 'closed_days' && is_array($value)) {
            return implode('、', array_map(fn ($d) => '週'.(self::WEEKDAYS[(int) $d] ?? '?'), $value));
        }
        if (is_array($value)) {
            return implode('、', array_map('strval', $value));
        }
        $value = (string) $value;
        if ($value === '') {
            return '';
        }

        return match (true) {
            in_array($field, ['total_amount', 'price'], true) => self::money($value),
            in_array($field, ['date', 'order_start_date', 'order_deadline_date', 'expires_on'], true) => Carbon::parse($value)->setTimezone(config('app.timezone'))->format('Y/n/j'),
            in_array($field, ['order_start', 'order_deadline'], true) => substr($value, 0, 5),
            default => self::VALUES[$field][$value] ?? (mb_strlen($value) > 30 ? mb_substr($value, 0, 30).'…' : $value),
        };
    }

    private static function money(mixed $value): string
    {
        return '$'.number_format((float) $value, 0);
    }
}
