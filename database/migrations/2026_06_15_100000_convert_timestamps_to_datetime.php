<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $simpleTables = [
        'restaurants',
        'menu_items',
        'daily_schedules',
        'orders',
        'order_items',
        'wallet_transactions',
        'schedule_images',
        'restaurant_images',
        'activity_logs',
    ];

    public function up(): void
    {
        // users
        Schema::table('users', function (Blueprint $table) {
            $table->dateTime('email_verified_at')->nullable()->change();
            $table->dateTime('created_at')->nullable()->change();
            $table->dateTime('updated_at')->nullable()->change();
        });

        // password_reset_tokens
        Schema::table('password_reset_tokens', function (Blueprint $table) {
            $table->dateTime('created_at')->nullable()->change();
        });

        // restaurants: also has deleted_at (softDeletes)
        Schema::table('restaurants', function (Blueprint $table) {
            $table->dateTime('created_at')->nullable()->change();
            $table->dateTime('updated_at')->nullable()->change();
            $table->dateTime('deleted_at')->nullable()->change();
        });

        // all other app tables (created_at + updated_at only)
        $others = [
            'menu_items', 'daily_schedules', 'orders', 'order_items',
            'wallet_transactions', 'schedule_images', 'restaurant_images',
            'activity_logs',
        ];
        foreach ($others as $tbl) {
            Schema::table($tbl, function (Blueprint $table) {
                $table->dateTime('created_at')->nullable()->change();
                $table->dateTime('updated_at')->nullable()->change();
            });
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('email_verified_at')->nullable()->change();
            $table->timestamp('created_at')->nullable()->change();
            $table->timestamp('updated_at')->nullable()->change();
        });

        Schema::table('password_reset_tokens', function (Blueprint $table) {
            $table->timestamp('created_at')->nullable()->change();
        });

        Schema::table('restaurants', function (Blueprint $table) {
            $table->timestamp('created_at')->nullable()->change();
            $table->timestamp('updated_at')->nullable()->change();
            $table->timestamp('deleted_at')->nullable()->change();
        });

        $others = [
            'menu_items', 'daily_schedules', 'orders', 'order_items',
            'wallet_transactions', 'schedule_images', 'restaurant_images',
            'activity_logs',
        ];
        foreach ($others as $tbl) {
            Schema::table($tbl, function (Blueprint $table) {
                $table->timestamp('created_at')->nullable()->change();
                $table->timestamp('updated_at')->nullable()->change();
            });
        }
    }
};