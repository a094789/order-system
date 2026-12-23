<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * 儲值餘額明細：每位用戶到某一天為止的儲值、消費與餘額（依交易時間）。
 *
 * 儲值＝儲值＋手動調整（退現金等負數會減回去）；消費＝訂餐扣款－退款（含修改訂單的補扣與退回）。
 * 因此「儲值－消費＝餘額」。另外支付的訂單不經過錢包，不列入。
 */
class BalanceReport
{
    /** @return Collection<int, array{name: string, is_active: bool, topup: string, spent: string, today: string, balance: string}> */
    public static function rows(Carbon $date): Collection
    {
        $start = $date->copy()->startOfDay();
        $end = $start->copy()->addDay();

        return User::query()
            ->where('created_at', '<', $end)
            ->withSum(['walletTransactions as topup' => fn ($q) => $q->whereIn('type', ['topup', 'adjustment'])->where('created_at', '<', $end)], 'amount')
            ->withSum(['walletTransactions as spent' => fn ($q) => $q->whereIn('type', ['deduction', 'refund'])->where('created_at', '<', $end)], 'amount')
            ->withSum(['walletTransactions as today' => fn ($q) => $q->whereIn('type', ['deduction', 'refund'])->where('created_at', '>=', $start)->where('created_at', '<', $end)], 'amount')
            // 餘額以用戶目前的餘額為準，往回扣掉該日之後的交易
            ->withSum(['walletTransactions as later' => fn ($q) => $q->where('created_at', '>=', $end)], 'amount')
            ->withCount('walletTransactions')
            ->orderBy('id')
            ->get()
            // 停用的帳號只要有過交易或還有餘額就要列出來，否則合計會對不起來
            ->filter(fn (User $u) => $u->is_active || $u->wallet_transactions_count > 0 || bccomp((string) $u->balance, '0', 2) !== 0)
            ->map(fn (User $u) => [
                'name' => $u->name,
                'is_active' => $u->is_active,
                'topup' => bcadd(self::decimal($u->topup), '0', 2),
                'spent' => bcsub('0', self::decimal($u->spent), 2),
                'today' => bcsub('0', self::decimal($u->today), 2),
                'balance' => bcsub((string) $u->balance, self::decimal($u->later), 2),
            ])
            ->values();
    }

    /** @return array{topup: string, spent: string, today: string, balance: string} */
    public static function totals(Collection $rows): array
    {
        return collect(['topup', 'spent', 'today', 'balance'])
            ->mapWithKeys(fn ($key) => [$key => $rows->reduce(fn (string $sum, array $row) => bcadd($sum, $row[$key], 2), '0.00')])
            ->all();
    }

    private static function decimal(mixed $value): string
    {
        return number_format((float) $value, 2, '.', '');
    }
}
