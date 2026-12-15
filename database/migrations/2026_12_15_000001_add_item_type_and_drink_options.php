<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('menu_items', function (Blueprint $table) {
            $table->string('type', 20)->default('food')->after('price');
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->string('sugar', 20)->nullable()->after('item_name');
            $table->string('ice', 20)->nullable()->after('sugar');
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn(['sugar', 'ice']);
        });

        Schema::table('menu_items', function (Blueprint $table) {
            $table->dropColumn('type');
        });
    }
};
