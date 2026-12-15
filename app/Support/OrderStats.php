<?php

namespace App\Support;

use App\Models\MenuItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Models\WalletTransaction;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * 後台數據統計。期間以「用餐日」（排程日期）為準，只計未取消的訂單。
 * 彙總在 PHP 端完成，避免依賴特定資料庫的日期函式（測試用 SQLite、正式用 MariaDB）。
 */
class OrderStats
{
    public const WEEKDAYS = ['日', '一', '二', '三', '四', '五', '六'];

    public function __construct(
        public readonly Carbon $from,
        public readonly Carbon $to,
        public readonly ?int $restaurantId = null,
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

    /** 總覽數字，與前一段等長期間比較 */
    public function summary(Collection $orders): array
    {
        $days = (int) $this->from->diffInDays($this->to) + 1;
        $prevTo = $this->from->copy()->subDay();
        $prev = $this->orders($prevTo->copy()->subDays($days - 1), $prevTo);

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
            'previousLabel' => $prevTo->copy()->subDays($days - 1)->format('m/d').'–'.$prevTo->format('m/d'),
            'cancelled' => $cancelled,
        ];
    }

    /** 每日訂單數與營業額（期間內每一天都有一筆，沒訂單為 0） */
    public function daily(Collection $orders): Collection
    {
        $byDate = $orders->groupBy(fn (Order $o) => $o->dailySchedule->date->toDateString());

        return collect(range(0, (int) $this->from->diffInDays($this->to)))->map(function ($i) use ($byDate) {
            $date = $this->from->copy()->addDays($i);
            $day = $byDate->get($date->toDateString(), collect());

            return [
                'date' => $date,
                'label' => $date->format('m/d').'（'.self::WEEKDAYS[$date->dayOfWeek].'）',
                'orders' => $day->count(),
                'revenue' => (float) $day->sum('total_amount'),
            ];
        });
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

    /** 消費排行，以及 30 天內沒有訂餐的啟用用戶 */
    public function users(Collection $orders, int $limit = 10): array
    {
        $top = $orders->groupBy('user_id')
            ->map(fn (Collection $o) => [
                'name' => $o->first()->user->name ?? '（已刪除）',
                'orders' => $o->count(),
                'amount' => (float) $o->sum('total_amount'),
            ])
            ->sortByDesc('amount')->take($limit)->values();

        $recent = Order::active()->where('created_at', '>=', now()->subDays(30))->distinct()->pluck('user_id');
        $inactive = User::where('is_active', true)->whereNotIn('id', $recent)->orderBy('name')->get(['id', 'name']);

        return ['top' => $top, 'inactive' => $inactive];
    }

    /** 期間內（依交易時間）的錢包進出，以及目前全部餘額 */
    public function wallet(): array
    {
        $tx = WalletTransaction::whereDate('created_at', '>=', $this->from->toDateString())
            ->whereDate('created_at', '<=', $this->to->toDateString())
            ->get(['type', 'amount']);
        $sum = fn (string $type) => (float) $tx->where('type', $type)->sum('amount');

        return [
            'topup' => $sum('topup'),
            'deduction' => -$sum('deduction'),
            'refund' => $sum('refund'),
            'adjustment' => $sum('adjustment'),
            'balance' => (float) User::sum('balance'),
        ];
    }

    /** 下單時間分佈：星期幾、幾點（依實際下單時間） */
    public function orderTimes(Collection $orders): array
    {
        $weekday = collect(range(1, 7))->map(fn ($d) => [
            'label' => '週'.self::WEEKDAYS[$d % 7],
            'orders' => $orders->filter(fn (Order $o) => $o->created_at->dayOfWeekIso === $d)->count(),
        ]);

        $hours = $orders->groupBy(fn (Order $o) => $o->created_at->hour);
        $first = (int) min($hours->keys()->min() ?? 8, 8);
        $last = (int) max($hours->keys()->max() ?? 18, 18);
        $hour = collect(range($first, $last))->map(fn ($h) => [
            'label' => sprintf('%02d 時', $h),
            'orders' => $hours->get($h, collect())->count(),
        ]);

        return ['weekday' => $weekday, 'hour' => $hour];
    }

    private function items(Collection $orders): Collection
    {
        return $orders->flatMap(fn (Order $o) => $o->items);
    }
}
