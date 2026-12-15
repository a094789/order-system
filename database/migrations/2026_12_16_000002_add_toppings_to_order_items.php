<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** 加價配料快照：[{id, name, price}]；unit_price 已含配料金額 */
    public function up(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->json('toppings')->nullable()->after('ice');
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn('toppings');
        });
    }
};
