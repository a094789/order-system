<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class Order extends Model
{
    public const STATUS_CONFIRMED = 'confirmed';

    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = ['user_id', 'daily_schedule_id', 'total_amount', 'note', 'proxy_admin_id', 'status'];

    protected function casts(): array
    {
        return ['total_amount' => 'decimal:2', 'paid_amount' => 'decimal:2'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function dailySchedule()
    {
        // 排程被刪除（軟刪除）後，訂單紀錄仍要能顯示餐廳與日期
        return $this->belongsTo(DailySchedule::class)->withTrashed();
    }

    public function proxyAdmin()
    {
        return $this->belongsTo(User::class, 'proxy_admin_id');
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    /** 未取消的訂單（統計、排程彙總都只算這些） */
    public function scopeActive(Builder $query): void
    {
        $query->where('status', '!=', self::STATUS_CANCELLED);
    }

    /** 這個人在這張訂單未取消的點餐（每人每張訂單最多一筆） */
    public static function activeFor(int $userId, int $scheduleId): ?self
    {
        return self::active()->where('user_id', $userId)->where('daily_schedule_id', $scheduleId)->oldest('id')->first();
    }

    /**
     * 某人在這些訂單點了什麼，例如「雞腿飯×2、紅茶」。
     *
     * @param  iterable<int>  $scheduleIds
     * @return Collection<int, string> DailySchedule id => 文字
     */
    public static function summariesFor(int $userId, iterable $scheduleIds): Collection
    {
        return self::active()->with('items')->where('user_id', $userId)->whereIn('daily_schedule_id', $scheduleIds)->get()
            ->toBase()
            ->groupBy('daily_schedule_id')
            ->map(fn ($orders) => $orders->map->itemsText()->implode('、'));
    }

    /** 點了什麼的一行摘要，例如「雞腿飯×2、紅茶」 */
    public function itemsText(): string
    {
        return $this->items->map(fn (OrderItem $i) => $i->displayName().($i->quantity > 1 ? '×'.$i->quantity : ''))->implode('、');
    }

    /** 本人現在能不能修改或取消這筆點餐 */
    public function isEditableByOwner(): bool
    {
        return ! $this->isCancelled() && ! $this->proxy_admin_id && $this->dailySchedule->isOrderable();
    }

    /** 訂單是否另外支付（沒有從錢包扣款） */
    public function isPaidSeparately(): bool
    {
        return $this->dailySchedule->pay_separately;
    }

    /** 另外支付：還要向對方收多少；負數表示要退還（收款後改便宜，或收款後取消） */
    public function amountDue(): string
    {
        return bcsub($this->isCancelled() ? '0' : (string) $this->total_amount, (string) ($this->paid_amount ?? '0'), 2);
    }

    /** 另外支付：已收款而且金額剛好 */
    public function isSettled(): bool
    {
        return $this->paid_amount !== null && bccomp($this->amountDue(), '0', 2) === 0;
    }

    public function isCancelled(): bool
    {
        return $this->status === self::STATUS_CANCELLED;
    }

    /**
     * 取消訂單並把金額全額退回錢包（「另外支付」的排程沒扣過款，只取消不退款）。重複呼叫不會重複退款。
     *
     * @return bool 這次呼叫是否真的取消了訂單
     */
    public function cancelAndRefund(?int $byUserId, ?string $refundNote = null): bool
    {
        return DB::transaction(function () use ($byUserId, $refundNote) {
            $order = self::whereKey($this->id)->lockForUpdate()->firstOrFail();
            if ($order->isCancelled()) {
                return false;
            }

            $order->status = self::STATUS_CANCELLED;
            $order->save();

            $schedule = $order->dailySchedule;
            $schedule->adjustWallet($order->user_id, (string) $order->total_amount, 'refund',
                $refundNote ?? '取消訂單退款：'.($schedule->restaurant->name ?? '餐廳').'（'.$schedule->date->format('m/d').'）', $byUserId);

            $this->setRawAttributes($order->getAttributes(), true);

            return true;
        });
    }
}
