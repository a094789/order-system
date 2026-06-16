<?php

namespace App\Observers;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;

class ActivityObserver
{
    public function created(Model $model): void
    {
        ActivityLog::record('create', $model);
    }

    public function updated(Model $model): void
    {
        $dirty = $model->getDirty();
        $skip  = ['updated_at','created_at','remember_token','password','balance'];
        $meaningful = array_diff_key($dirty, array_flip($skip));
        if (empty($meaningful)) return;

        $original = array_intersect_key($model->getOriginal(), $meaningful);
        ActivityLog::record('update', $model, $meaningful, $original);
    }

    public function deleted(Model $model): void
    {
        ActivityLog::record('delete', $model);
    }
}