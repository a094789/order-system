<?php
$base = '/var/www/order-system';

// 1. Update ScheduleController::destroy()
$ctrlPath = $base . '/app/Http/Controllers/Admin/ScheduleController.php';
$ctrl = file_get_contents($ctrlPath);

// Add DB and WalletTransaction imports
$ctrl = str_replace(
    "use App\Http\Controllers\Controller;\nuse App\Models\DailySchedule;\nuse App\Models\Restaurant;\nuse App\Models\ScheduleImage;\nuse Carbon\Carbon;\nuse Illuminate\Http\Request;",
    "use App\Http\Controllers\Controller;\nuse App\Models\DailySchedule;\nuse App\Models\Restaurant;\nuse App\Models\ScheduleImage;\nuse App\Models\WalletTransaction;\nuse Carbon\Carbon;\nuse Illuminate\Http\Request;\nuse Illuminate\Support\Facades\DB;",
    $ctrl
);

// Replace destroy() method
$oldDestroy = '    public function destroy(DailySchedule $schedule)
    {
        if ($schedule->isDeadlinePassed()) {
            return redirect()->route(\'admin.schedules.index\')
                ->withErrors([\'message\' => \'訂餐截止後不可刪除排程。\']);
        }

        $schedule->delete();

        return redirect()->route(\'admin.schedules.index\')->with(\'success\', \'排程已刪除。\');
    }';

$newDestroy = '    public function destroy(DailySchedule $schedule)
    {
        if ($schedule->isDeadlinePassed()) {
            return redirect()->route(\'admin.schedules.index\')
                ->withErrors([\'message\' => \'訂餐截止後不可刪除排程。\']);
        }

        DB::transaction(function () use ($schedule) {
            $orders = $schedule->orders()->with(\'user\')->get();
            $restaurantName = $schedule->restaurant->name ?? \'餐廳\';
            $dateLabel = $schedule->date->format(\'m/d\');

            foreach ($orders as $order) {
                if ($order->total_amount > 0) {
                    $order->user->increment(\'balance\', $order->total_amount);
                    WalletTransaction::create([
                        \'user_id\'    => $order->user_id,
                        \'amount\'     => $order->total_amount,
                        \'type\'       => \'adjustment\',
                        \'note\'       => "排程取消退款：{$restaurantName} {$dateLabel}",
                        \'created_by\' => auth()->id(),
                    ]);
                }
                $order->items()->delete();
                $order->delete();
            }

            $schedule->delete();
        });

        return redirect()->route(\'admin.schedules.index\')->with(\'success\', \'排程已刪除，訂單已全數退款。\');
    }';

$ctrl = str_replace($oldDestroy, $newDestroy, $ctrl);
file_put_contents($ctrlPath, $ctrl);
echo "[OK] ScheduleController::destroy() updated\n";

// 2. Update view confirm message
$viewPath = $base . '/resources/views/admin/schedules/index.blade.php';
$view = file_get_contents($viewPath);

$view = str_replace(
    "onsubmit=\"return confirm('確定刪除此排程？')\"",
    'onsubmit="return confirm({{ $schedule->orders->count() > 0 ? \'json(\'此排程有 \' . $schedule->orders->count() . \' 筆訂單，刪除後將自動退款給所有訂購者。確定刪除？\')\' : \'json(\'確定刪除此排程？\')\' }})"',
    $view
);

// Simpler approach for the confirm message
$view = file_get_contents($viewPath);
$view = str_replace(
    "onsubmit=\"return confirm('確定刪除此排程？')\"",
    "onsubmit=\"return confirm(@js(\$schedule->orders->count() > 0 ? '此排程有 ' . \$schedule->orders->count() . ' 筆訂單，刪除後將自動退款。確定刪除？' : '確定刪除此排程？'))\"",
    $view
);
file_put_contents($viewPath, $view);
echo "[OK] index.blade.php confirm message updated\n";

echo "All done.\n";