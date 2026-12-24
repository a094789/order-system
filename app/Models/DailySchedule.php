<?php

namespace App\Models;

use App\Support\Wallet;
use Illuminate\Database\Eloquent\Builder;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;

class DailySchedule extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'restaurant_id',
        'date',
        'order_start',
        'order_start_date',
        'order_deadline',
        'order_deadline_date',
        'pay_separately',
    ];

    protected $attributes = ['pay_separately' => false];

    protected static function booted(): void
    {
        static::creating(function (self $schedule) {
            $schedule->number ??= self::nextNumber();
        });
    }

    /** 下一個訂單編號：建立日期＋當天第幾張（例：20261223-01）。已刪除的也算，編號不重複使用 */
    public static function nextNumber(): string
    {
        $day = now()->format('Ymd');
        $last = self::withTrashed()->where('number', 'like', $day.'-%')->pluck('number')
            ->max(fn (string $number) => (int) substr($number, 9));

        return sprintf('%s-%02d', $day, $last + 1);
    }

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'order_start_date' => 'date',
            'order_deadline_date' => 'date',
            'pay_separately' => 'boolean',
        ];
    }

    public function restaurant()
    {
        return $this->belongsTo(Restaurant::class)->withTrashed();
    }

    /** 未取消的訂單 */
    public function orders()
    {
        return $this->hasMany(Order::class)->where('status', '!=', Order::STATUS_CANCELLED);
    }

    /** 另外支付：收過款後又取消、還沒退還的點餐 */
    public function refundsDue()
    {
        return $this->hasMany(Order::class)->where('status', Order::STATUS_CANCELLED)->where('paid_amount', '>', 0);
    }

    /**
     * 後台首頁用：今天用餐，或現在正開放訂餐的訂單，先截止的在前。
     *
     * @return Collection<int, self>
     */
    public static function forToday(): Collection
    {
        return self::with(['restaurant', 'orders'])
            ->where(fn ($q) => $q->whereDate('date', today())
                ->orWhereRaw('COALESCE(order_start_date, date) < ? AND COALESCE(order_deadline_date, date) >= ?', [today()->addDay()->toDateString(), today()->toDateString()]))
            ->get()
            ->filter(fn (self $s) => $s->date->isToday() || $s->isOrderable())
            ->sortBy(fn (self $s) => $s->orderDeadlineAt())
            ->values()
            ->toBase();
    }

    /** 狀態文字與標籤樣式 */
    public function statusBadge(): array
    {
        return match (true) {
            $this->isOrderable() => ['訂餐中', 'is-go'],
            $this->isDeadlinePassed() => ['已截止', ''],
            ! $this->isRestaurantAvailable() => ['餐廳已停用，暫停訂餐', 'is-stop'],
            default => ['尚未開放', 'is-tint'],
        };
    }

    /**
     * 品項統計（同品項、同甜度冰塊加料合併）。用於訂單頁與列印單。
     * 同一種商品排在一起：商品依總數量多到少，商品內再依各種做法的數量多到少。
     *
     * @return Collection<string, array{quantity: int, amount: string}> 品項全名 => 數量與金額
     */
    public function itemSummary(): Collection
    {
        $all = $this->orders->toBase()->flatMap(fn (Order $order) => $order->items);
        $productTotals = $all->groupBy(fn (OrderItem $item) => $item->displayName())->map(fn (Collection $items) => (int) $items->sum('quantity'));
        $sortKey = fn (Collection $items) => [
            -$productTotals[$items->first()->displayName()], $items->first()->displayName(), -$items->sum('quantity'), $items->first()->fullName(),
        ];

        return $all
            ->groupBy(fn (OrderItem $item) => $item->fullName())
            ->sort(fn (Collection $a, Collection $b) => $sortKey($a) <=> $sortKey($b))
            ->map(fn (Collection $items) => [
                'quantity' => (int) $items->sum('quantity'),
                'amount' => $items->reduce(fn (string $sum, OrderItem $i) => bcadd($sum, bcmul((string) $i->unit_price, (string) $i->quantity, 2), 2), '0'),
            ]);
    }

    /**
     * 這個排程的訂單要扣款、補差額或退款時都走這裡；「另外支付」的排程完全不動錢包。
     * 必須在 DB::transaction() 裡呼叫，參數同 Wallet::adjust()。
     */
    public function adjustWallet(int $userId, string $delta, string $type, string $note, ?int $createdBy): void
    {
        if (! $this->pay_separately) {
            Wallet::adjust($userId, $delta, $type, $note, $createdBy);
        }
    }

    public function orderStartAt(): Carbon
    {
        $date = $this->order_start_date ?? $this->date;
        return Carbon::parse($date->format('Y-m-d') . ' ' . $this->order_start);
    }

    /** 實際截止時間；最晚到用餐日當天結束，設定得比用餐日晚也一樣（建立與調整時會擋，這裡處理舊資料） */
    public function orderDeadlineAt(): Carbon
    {
        $date = $this->order_deadline_date ?? $this->date;

        return Carbon::parse($date->format('Y-m-d').' '.$this->order_deadline)
            ->min($this->date->copy()->endOfDay()->startOfSecond());
    }

    /** 今天還沒結束訂餐：截止日與用餐日都還沒過（今天幾點截止不看） */
    public function scopeNotOver(Builder $query): void
    {
        $query->whereRaw('COALESCE(order_deadline_date, date) >= ?', [today()->toDateString()])
            ->whereDate('date', '>=', today()->toDateString());
    }

    public function isStarted(): bool
    {
        return now() >= $this->orderStartAt();
    }

    public function isDeadlinePassed(): bool
    {
        return now() > $this->orderDeadlineAt();
    }

    /** 餐廳仍在營業（未停用、未刪除）；停用或刪除後，已排好的排程也不能再下單 */
    public function isRestaurantAvailable(): bool
    {
        $restaurant = $this->restaurant;

        return $restaurant !== null && $restaurant->is_active && ! $restaurant->trashed();
    }

    public function isOrderable(): bool
    {
        return $this->isRestaurantAvailable() && $this->isStarted() && !$this->isDeadlinePassed();
    }

    /** 只取餐廳仍在營業的排程（restaurant 關聯含已刪除，這裡要明確排除） */
    public function scopeWithAvailableRestaurant(Builder $query): void
    {
        $query->whereHas('restaurant', fn ($q) => $q->where('is_active', true)->whereNull('restaurants.deleted_at'));
    }

    /**
     * 各餐廳尚未截止、且有訂單的排程數與訂單數（停用餐廳時提醒管理員用）；沒有這種訂單的餐廳不列入。
     *
     * @return Collection<int, array{schedules: int, orders: int}> 餐廳 id => 數量
     */
    public static function openOrderCounts(array $restaurantIds): Collection
    {
        return self::whereIn('restaurant_id', $restaurantIds)
            ->notOver()
            ->withCount('orders')
            ->get()
            ->filter(fn ($s) => $s->orders_count > 0 && ! $s->isDeadlinePassed())
            ->groupBy('restaurant_id')
            ->map(fn ($group) => ['schedules' => $group->count(), 'orders' => (int) $group->sum('orders_count')])
            ->toBase();
    }

    /** 用餐日，例：2026/12/28（一）；畫面上要接「用餐」，才不會和截止日搞混 */
    public function mealDateDisplay(): string
    {
        return $this->date->format('Y/n/j').'（'.['日', '一', '二', '三', '四', '五', '六'][$this->date->dayOfWeek].'）';
    }

    /** 開放／截止時間一律帶年月日，避免被誤會成當天 */
    public function orderStartDisplay(): string
    {
        $startDate = $this->order_start_date ?? $this->date;
        return $startDate->format('Y/n/j') . ' ' . Carbon::parse($this->order_start)->format('H:i');
    }

    public function orderDeadlineDisplay(): string
    {
        return $this->orderDeadlineAt()->format('Y/n/j H:i');
    }
}