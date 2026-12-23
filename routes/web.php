<?php

use App\Http\Controllers\Auth\CyutSsoController;
use App\Http\Controllers\Auth\SsoRequestController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\WalletController;
use App\Http\Controllers\Admin\BalanceController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\SsoExceptionController;
use App\Http\Controllers\Admin\StatsController;
use App\Http\Controllers\Admin\RestaurantController;
use App\Http\Controllers\Admin\MenuItemController;
use App\Http\Controllers\Admin\ScheduleController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\WalletController as AdminWalletController;
use App\Models\DailySchedule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect(auth()->user()->homeUrl())
        : redirect()->route('login');
})->name('home');

// 學校單一登入（callback 網址要和學校登記的一致）
Route::get('/auth/cyut', [CyutSsoController::class, 'redirect'])->name('sso.redirect');
Route::get('/auth/callback', [CyutSsoController::class, 'callback'])->middleware('throttle:30,1')->name('sso.callback');
// 單位沒有開放的教職員：申請使用（還沒登入，身分存在 session）
Route::get('/access-request', [SsoRequestController::class, 'create'])->name('sso.request.create');
Route::post('/access-request', [SsoRequestController::class, 'store'])->middleware('throttle:10,1')->name('sso.request.store');
Route::post('/access-request/leave', [SsoRequestController::class, 'leave'])->name('sso.request.leave');

// 一般用戶路由
Route::middleware(['auth', 'role:user'])->group(function () {
    Route::get('/menu', [MenuController::class, 'index'])->name('menu.index');
    Route::get('/menu/more', [MenuController::class, 'more'])->name('menu.more');
    Route::get('/menu/past', [MenuController::class, 'past'])->name('menu.past');
    Route::get('/menu/{schedule}', [MenuController::class, 'show'])->name('menu.show');
    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::post('/orders', [OrderController::class, 'store'])->name('orders.store');
    Route::get('/orders/{order}/edit', [OrderController::class, 'edit'])->name('orders.edit');
    Route::patch('/orders/{order}', [OrderController::class, 'update'])->name('orders.update');
    Route::delete('/orders/{order}', [OrderController::class, 'cancel'])->name('orders.cancel');
    Route::get('/wallet', [WalletController::class, 'index'])->name('wallet.index');
});

// 管理員路由
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/stats', [StatsController::class, 'index'])->name('stats.index');
    Route::get('/stats/export', [StatsController::class, 'export'])->name('stats.export');

    Route::resource('restaurants', RestaurantController::class);
    Route::patch('/restaurants/{restaurant}/restore', [RestaurantController::class, 'restore'])->withTrashed()->name('restaurants.restore');
    Route::patch('/restaurants/{restaurant}/active', [RestaurantController::class, 'setActive'])->name('restaurants.set-active');
    Route::post('/restaurants/{restaurant}/menu-images', [RestaurantController::class, 'storeMenuImage'])->name('restaurants.menu-images.store');
    Route::delete('/restaurants/{restaurant}/menu-images/{image}', [RestaurantController::class, 'destroyMenuImage'])->name('restaurants.menu-images.destroy');
    Route::resource('restaurants.menu', MenuItemController::class)->shallow();

    // 一張訂單＝一間餐廳在某天的一次訂餐（DailySchedule），網址用訂單編號，例：/admin/orders/20261223-01
    Route::get('/orders', [ScheduleController::class, 'index'])->name('schedules.index');
    Route::post('/orders', [ScheduleController::class, 'store'])->name('schedules.store');
    Route::get('/orders/{schedule:number}', [ScheduleController::class, 'show'])->name('schedules.show');
    Route::get('/orders/{schedule:number}/print', [ScheduleController::class, 'print'])->name('schedules.print');
    Route::patch('/orders/{schedule:number}', [ScheduleController::class, 'update'])->name('schedules.update');
    Route::delete('/orders/{schedule:number}', [ScheduleController::class, 'destroy'])->name('schedules.destroy');
    // 取消某位用戶點的餐
    Route::patch('/member-orders/{order}/paid', [ScheduleController::class, 'setPaid'])->name('orders.set-paid');
    Route::delete('/member-orders/{order}', [ScheduleController::class, 'cancelOrder'])->name('orders.cancel');
    // 舊網址
    Route::get('/schedules', fn (Request $request) => redirect()->route('admin.schedules.index', $request->query()));
    Route::get('/schedules/{schedule}', fn (DailySchedule $schedule) => redirect()->route('admin.schedules.show', $schedule));

    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
    Route::patch('/users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::patch('/users/{user}/toggle-active', [UserController::class, 'toggleActive'])->name('users.toggle-active');
    Route::patch('/users/{user}/toggle-role', [UserController::class, 'toggleRole'])->name('users.toggle-role');
    Route::get('/users/{user}/proxy-order', [UserController::class, 'proxyOrder'])->name('users.proxy-order');
    Route::get('/users/{user}/proxy-order/{schedule}', [UserController::class, 'proxyOrderShow'])->name('users.proxy-order.show');
    Route::post('/users/{user}/proxy-order', [UserController::class, 'storeProxyOrder'])->name('users.proxy-order.store');

    Route::get('/wallet', [AdminWalletController::class, 'index'])->name('wallet.index');
    Route::post('/wallet', [AdminWalletController::class, 'store'])->name('wallet.store');
    Route::get('/balances', [BalanceController::class, 'index'])->name('balances.index');
    Route::get('/balances/print', [BalanceController::class, 'print'])->name('balances.print');
    Route::get('/sso-exceptions', [SsoExceptionController::class, 'index'])->name('sso-exceptions.index');
    Route::post('/sso-exceptions', [SsoExceptionController::class, 'store'])->name('sso-exceptions.store');
    Route::delete('/sso-exceptions/{exception}', [SsoExceptionController::class, 'destroy'])->name('sso-exceptions.destroy');
    Route::post('/sso-requests/{ssoRequest}/approve', [SsoExceptionController::class, 'approve'])->name('sso-exceptions.approve');
    Route::post('/sso-requests/{ssoRequest}/reject', [SsoExceptionController::class, 'reject'])->name('sso-exceptions.reject');
    Route::delete('/sso-requests/{ssoRequest}', [SsoExceptionController::class, 'reopen'])->name('sso-exceptions.reopen');
    Route::get('/activity-logs', [ActivityLogController::class, 'index'])->name('activity-logs.index');
});

// 登入、註冊、忘記密碼、兩步驟驗證等路由由 Laravel Fortify 註冊
require __DIR__.'/settings.php';