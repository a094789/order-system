<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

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
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'order_start_date' => 'date',
            'order_deadline_date' => 'date',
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

    public function images()
    {
        return $this->hasMany(ScheduleImage::class)->orderBy('sort_order');
    }

    public function orderStartAt(): Carbon
    {
        $date = $this->order_start_date ?? $this->date;
        return Carbon::parse($date->format('Y-m-d') . ' ' . $this->order_start);
    }

    public function orderDeadlineAt(): Carbon
    {
        $date = $this->order_deadline_date ?? $this->date;
        return Carbon::parse($date->format('Y-m-d') . ' ' . $this->order_deadline);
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

    /** 尚未截止、但有訂單的排程數與訂單數（餐廳停用或刪除時提醒管理員用） */
    public static function openOrdersSummary(int $restaurantId): array
    {
        $schedules = self::where('restaurant_id', $restaurantId)
            ->whereRaw('COALESCE(order_deadline_date, date) >= ?', [today()->toDateString()])
            ->withCount('orders')
            ->get()
            ->reject->isDeadlinePassed()
            ->filter(fn ($s) => $s->orders_count > 0);

        return ['schedules' => $schedules->count(), 'orders' => $schedules->sum('orders_count')];
    }

    public function orderStartDisplay(): string
    {
        $startDate = $this->order_start_date ?? $this->date;
        return $startDate->format('m/d') . ' ' . Carbon::parse($this->order_start)->format('H:i');
    }

    public function orderDeadlineDisplay(): string
    {
        $deadlineDate = $this->order_deadline_date ?? $this->date;
        return $deadlineDate->format('m/d') . ' ' . Carbon::parse($this->order_deadline)->format('H:i');
    }
}