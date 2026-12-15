<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * 飲料可選的甜度／冰塊：
     *  null  = 全部可選（預設）
     *  [...] = 只能選這些
     *  []    = 店家固定，不能選
     */
    public function up(): void
    {
        Schema::table('menu_items', function (Blueprint $table) {
            $table->json('sugar_options')->nullable()->after('type');
            $table->json('ice_options')->nullable()->after('sugar_options');
        });
    }

    public function down(): void
    {
        Schema::table('menu_items', function (Blueprint $table) {
            $table->dropColumn(['sugar_options', 'ice_options']);
        });
    }
};
