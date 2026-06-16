<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ScheduleImage extends Model
{
    protected $fillable = ['daily_schedule_id', 'image_path', 'sort_order'];

    public function schedule()
    {
        return $this->belongsTo(DailySchedule::class, 'daily_schedule_id');
    }
}