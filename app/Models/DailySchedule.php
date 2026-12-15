<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class DailySchedule extends Model
{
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

    public function isOrderable(): bool
    {
        return $this->isStarted() && !$this->isDeadlinePassed();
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