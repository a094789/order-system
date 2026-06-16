<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Restaurant extends Model
{
    use SoftDeletes;

    protected $fillable = ['name', 'description', 'phone', 'image_path', 'is_active', 'closed_days'];

    protected function casts(): array
    {
        return [
            'is_active'   => 'boolean',
            'closed_days' => 'array',
        ];
    }

    public function menuImages()
    {
        return $this->hasMany(RestaurantImage::class)->orderBy('sort_order');
    }

    public function menuItems()
    {
        return $this->hasMany(MenuItem::class);
    }

    public function dailySchedules()
    {
        return $this->hasMany(DailySchedule::class);
    }
}