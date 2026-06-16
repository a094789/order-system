<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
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
        return $this->belongsTo(DailySchedule::class);
    }

    public function proxyAdmin()
    {
        return $this->belongsTo(User::class, 'proxy_admin_id');
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }
}