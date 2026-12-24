<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * 每個人在同一張訂單只能有一筆未取消的點餐：把以前重複點的合併到最早那一筆。
 * 金額是相加，不動錢包餘額與交易紀錄；已取消的點餐不處理。
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            $groups = DB::table('orders')->where('status', '!=', 'cancelled')->orderBy('id')->lockForUpdate()->get()
                ->groupBy(fn ($o) => $o->user_id.'-'.$o->daily_schedule_id)
                ->filter(fn ($orders) => $orders->count() > 1);

            foreach ($groups as $orders) {
                $sum = fn (string $column) => $orders->pluck($column)->reject(fn ($v) => $v === null)
                    ->reduce(fn ($carry, $v) => bcadd($carry ?? '0', (string) $v, 2));
                $keep = $orders->first()->id;
                $others = $orders->skip(1)->pluck('id');

                DB::table('order_items')->whereIn('order_id', $others)->update(['order_id' => $keep]);
                DB::table('orders')->where('id', $keep)->update([
                    'total_amount' => $sum('total_amount'),
                    'paid_amount' => $sum('paid_amount'),
                    'note' => $orders->pluck('note')->filter()->unique()->implode('；') ?: null,
                    // 其中有自己點的，合併後就讓本人可以修改
                    'proxy_admin_id' => $orders->contains(fn ($o) => $o->proxy_admin_id === null) ? null : $orders->first()->proxy_admin_id,
                ]);
                DB::table('orders')->whereIn('id', $others)->delete();
            }
        });
    }

    public function down(): void
    {
        // 合併後無法還原成原本的多筆
    }
};
