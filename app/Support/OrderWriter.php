<?php

namespace App\Support;

use App\Models\DailySchedule;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * 寫入點餐：下單、改單、代訂共用，包含錢包扣款與補差額。
 * 每個人在同一張訂單（DailySchedule）只能有一筆未取消的點餐。
 */
class OrderWriter
{
    /**
     * 新增一筆點餐並扣款。
     *
     * @param  array{lines: list<array<string, mixed>>, total: string}  $built  OrderLineBuilder::build() 的結果
     * @return ?Order 已經有未取消的點餐時不新增，回傳 null
     *
     * @throws \App\Exceptions\InsufficientBalanceException
     */
    public static function create(DailySchedule $schedule, User $user, array $built, ?string $note, ?int $proxyAdminId = null): ?Order
    {
        return DB::transaction(function () use ($schedule, $user, $built, $note, $proxyAdminId) {
            // 先鎖住用戶再檢查，連點兩下或開兩個分頁同時送出時，後到的會看到先到的那筆
            User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            if (Order::activeFor($user->id, $schedule->id)) {
                return null;
            }

            $order = Order::create([
                'user_id' => $user->id,
                'daily_schedule_id' => $schedule->id,
                'total_amount' => $built['total'],
                'note' => $note,
                'proxy_admin_id' => $proxyAdminId,
                'status' => Order::STATUS_CONFIRMED,
            ]);
            $order->items()->createMany($built['lines']);

            $schedule->adjustWallet($user->id, bcmul($built['total'], '-1', 2), 'deduction',
                ($proxyAdminId ? '代訂餐扣款：' : '訂餐扣款：').self::label($schedule), $proxyAdminId ?? $user->id);

            return $order;
        });
    }

    /**
     * 用新的明細取代原本的點餐，並補扣或退回差額。
     *
     * @param  array{lines: list<array<string, mixed>>, total: string}  $built
     * @return bool 點餐已被取消時不修改，回傳 false
     *
     * @throws \App\Exceptions\InsufficientBalanceException
     */
    public static function update(Order $order, array $built, ?string $note, int $byUserId): bool
    {
        return DB::transaction(function () use ($order, $built, $note, $byUserId) {
            // 鎖住訂單，用最新的金額計算差額，避免同時修改造成重複扣退款
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($order->isCancelled()) {
                return false;
            }
            $diff = bcsub($built['total'], (string) $order->total_amount, 2);

            $order->items()->delete();
            $order->items()->createMany($built['lines']);
            $order->total_amount = $built['total'];
            $order->note = $note;
            $order->save();

            // 補扣算扣款、退回算退款；adjustment 只留給管理員手動調整
            $schedule = $order->dailySchedule;
            $schedule->adjustWallet($order->user_id, bcmul($diff, '-1', 2), bccomp($diff, '0', 2) > 0 ? 'deduction' : 'refund',
                '修改訂單調整：'.self::label($schedule), $byUserId);

            return true;
        });
    }

    private static function label(DailySchedule $schedule): string
    {
        return $schedule->restaurant->name.'（'.$schedule->date->format('m/d').'）';
    }
}
