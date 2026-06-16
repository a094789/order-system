<?php

namespace App\Providers;

use App\Models\DailySchedule;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\Restaurant;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Observers\ActivityObserver;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Restaurant::observe(ActivityObserver::class);
        MenuItem::observe(ActivityObserver::class);
        DailySchedule::observe(ActivityObserver::class);
        User::observe(ActivityObserver::class);
        Order::observe(ActivityObserver::class);
        WalletTransaction::observe(ActivityObserver::class);
    }
}
