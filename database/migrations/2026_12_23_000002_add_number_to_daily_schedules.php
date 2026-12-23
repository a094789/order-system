<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 訂單編號：建立日期＋當天第幾張（例：20261223-01）。既有資料依建立時間補上。
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('daily_schedules', function (Blueprint $table) {
            $table->string('number', 20)->nullable();
        });

        $count = [];
        foreach (DB::table('daily_schedules')->orderBy('id')->get(['id', 'date', 'created_at']) as $row) {
            $day = Carbon::parse($row->created_at ?? $row->date)->format('Ymd');
            $count[$day] = ($count[$day] ?? 0) + 1;
            DB::table('daily_schedules')->where('id', $row->id)->update(['number' => sprintf('%s-%02d', $day, $count[$day])]);
        }

        Schema::table('daily_schedules', function (Blueprint $table) {
            $table->unique('number');
        });
    }

    public function down(): void
    {
        Schema::table('daily_schedules', function (Blueprint $table) {
            $table->dropUnique(['number']);
            $table->dropColumn('number');
        });
    }
};
