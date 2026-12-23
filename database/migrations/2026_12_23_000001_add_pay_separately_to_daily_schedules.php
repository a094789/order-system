<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 排程可設定「另外支付」：訂單照常記錄金額，但不從用戶錢包扣款，取消時也不退款。
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('daily_schedules', function (Blueprint $table) {
            $table->boolean('pay_separately')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('daily_schedules', function (Blueprint $table) {
            $table->dropColumn('pay_separately');
        });
    }
};
