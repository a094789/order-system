<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DailySchedule;
use App\Models\Order;
use App\Models\Restaurant;
use App\Models\SsoRequest;
use App\Models\User;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        $userCount = User::count();
        $restaurantCount = Restaurant::where('is_active', true)->count();
        $todayOrders = Order::active()->whereHas('dailySchedule', fn($q) => $q->whereDate('date', today()))->count();
        $todayRevenue = Order::active()->whereHas('dailySchedule', fn($q) => $q->whereDate('date', today()))->sum('total_amount');

        $schedules = DailySchedule::forToday();

        $pendingRequests = SsoRequest::pendingCount();

        return view('admin.dashboard', compact('pendingRequests', 'schedules', 'userCount', 'restaurantCount', 'todayOrders', 'todayRevenue'));
    }
}