<?php

namespace App\Support;

use App\Models\MenuItem;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * 後台數據統計。期間以「用餐日」（排程日期）為準，只計未取消的訂單。
 * 彙總在 PHP 端完成，避免依賴特定資料庫的日期函式（測試用 SQLite、正式用 MariaDB）。
 */
class OrderStats
{
    public function __construct(
        public readonly Carbon $from,
        public readonly Carbon $to,
        public readonly ?int $restaurantId = null,
        public readonly bool $compareLastYear = false,
    ) {}

    /** 期間內的訂單（含明細、用戶、餐廳） */
    public function orders(?Carbon $from = null, ?Carbon $to = null): Collection
    {
        return Order::active()
            ->with(['items', 'user', 'dailySchedule.restaurant'])
            ->whereHas('dailySchedule', function ($q) use ($from, $to) {
                $q->whereDate('date', '>=', ($from ?? $this->from)->toDateString())
                    ->whereDate('date', '<=', ($to ?? $this->to)->toDateString());
                if ($this->restaurantId) {
                    $q->where('restaurant_id', $this->restaurantId);
                }
            })
            ->get();
    }

    /** 總覽數字；compareLastYear 時與去年同期比較 */
    public function summary(Collection $orders): array
    {
        $prevFrom = $this->from->copy()->subYearNoOverflow();
        $prevTo = $this->to->copy()->subYearNoOverflow();
        $prev = $this->compareLastYear ? $this->orders($prevFrom, $prevTo) : collect();

        $metrics = fn (Collection $o) => [
            'orders' => $o->count(),
            'revenue' => (float) $o->sum('total_amount'),
            'users' => $o->pluck('user_id')->unique()->count(),
            'average' => $o->count() ? (float) $o->avg('total_amount') : 0.0,
        ];

        $now = $metrics($orders);
        $before = $metrics($prev);

        $cancelled = Order::where('status', Order::STATUS_CANCELLED)
            ->whereHas('dailySchedule', function ($q) {
                $q->whereDate('date', '>=', $this->from->toDateString())->whereDate('date', '<=', $this->to->toDateString());
                if ($this->restaurantId) {
                    $q->where('restaurant_id', $this->restaurantId);
                }
            })->count();

        return [
            'now' => $now,
            'change' => collect($now)->map(fn ($v, $k) => $before[$k] > 0 ? ($v - $before[$k]) / $before[$k] * 100 : null)->all(),
            'previousLabel' => $this->compareLastYear ? $prevFrom->format('Y/n/j').' – '.$prevTo->format('Y/n/j') : null,
            'cancelled' => $cancelled,
        ];
    }

    public function restaurants(Collection $orders): Collection
    {
        $total = max((float) $orders->sum('total_amount'), 1);

        return $orders->groupBy(fn (Order $o) => $o->dailySchedule->restaurant->name ?? '（已刪除）')
            ->map(fn (Collection $o, $name) => [
                'name' => $name,
                'orders' => $o->count(),
                'revenue' => (float) $o->sum('total_amount'),
                'share' => $o->sum('total_amount') / $total * 100,
            ])
            ->sortByDesc('revenue')->values();
    }

    /** 熱門品項（不分甜度冰塊），依數量排序 */
    public function topItems(Collection $orders, int $limit = 10): Collection
    {
        return $this->items($orders)
            ->groupBy(fn (OrderItem $i) => $i->displayName())
            ->map(fn (Collection $items, $name) => [
                'name' => $name,
                'quantity' => (int) $items->sum('quantity'),
                'revenue' => (float) $items->sum(fn (OrderItem $i) => $i->unit_price * $i->quantity),
            ])
            ->sortByDesc('quantity')->take($limit)->values();
    }

    /** 飲料偏好：甜度、冰塊、最常見組合與加料（依杯數） */
    public function drinkPreferences(Collection $orders): array
    {
        $drinks = $this->items($orders)->filter(fn (OrderItem $i) => $i->sugar || $i->ice);
        $cups = max((int) $drinks->sum('quantity'), 1);

        // 店家固定的甜度冰塊不是客人的選擇，不列入偏好
        $sugarFixed = fn (OrderItem $i) => ! $i->sugar || $i->sugar === MenuItem::FIXED_SUGAR;
        $iceFixed = fn (OrderItem $i) => ! $i->ice || $i->ice === MenuItem::FIXED_ICE;
        $count = function (Collection $items, callable $key) {
            $total = max((int) $items->sum('quantity'), 1);

            return $items->groupBy($key)
                ->map(fn (Collection $g, $label) => ['label' => $label, 'quantity' => (int) $g->sum('quantity'), 'share' => $g->sum('quantity') / $total * 100])
                ->sortByDesc('quantity')->values();
        };

        $toppings = $drinks->flatMap(fn (OrderItem $i) => collect($i->toppings ?? [])->map(fn ($t) => ['name' => $t['name'], 'quantity' => $i->quantity]))
            ->groupBy('name')
            ->map(fn (Collection $g, $name) => ['label' => $name, 'quantity' => (int) $g->sum('quantity'), 'share' => $g->sum('quantity') / $cups * 100])
            ->sortByDesc('quantity')->values();

        return [
            'cups' => (int) $drinks->sum('quantity'),
            'sugar' => $count($drinks->reject($sugarFixed), fn (OrderItem $i) => $i->sugar),
            'ice' => $count($drinks->reject($iceFixed), fn (OrderItem $i) => $i->ice),
            'combos' => $count($drinks->reject(fn ($i) => $sugarFixed($i) || $iceFixed($i)), fn (OrderItem $i) => $i->sugar.'／'.$i->ice)->take(8),
            'toppings' => $toppings,
        ];
    }

    private function items(Collection $orders): Collection
    {
        return $orders->flatMap(fn (Order $o) => $o->items);
    }
}
