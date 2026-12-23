<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Order extends Model
{
    public const STATUS_CONFIRMED = 'confirmed';

    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = ['user_id', 'daily_schedule_id', 'total_amount', 'note', 'proxy_admin_id', 'status'];

    protected function casts(): array
    {
        return ['total_amount' => 'decimal:2'];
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

    /** 訂單是否另外支付（沒有從錢包扣款） */
    public function isPaidSeparately(): bool
    {
        return $this->dailySchedule->pay_separately;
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
