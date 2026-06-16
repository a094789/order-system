<?php
require '/var/www/order-system/vendor/autoload.php';
$app = require '/var/www/order-system/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\DailySchedule;
use App\Models\Restaurant;

$rids = Restaurant::pluck('id')->values()->toArray();
if (empty($rids)) { die("No restaurants found.\n"); }

// 5 筆，用餐日各不同，但訂餐窗口都在 2026-06-15 09:xx ~ 17:xx
// 確保 14:40 時 isOrderable() = true
$slots = [
    ['date' => '2026-06-16', 'start' => '09:00:00', 'end' => '17:00:00'],
    ['date' => '2026-06-17', 'start' => '10:00:00', 'end' => '16:30:00'],
    ['date' => '2026-06-18', 'start' => '08:30:00', 'end' => '17:30:00'],
    ['date' => '2026-06-19', 'start' => '09:30:00', 'end' => '15:30:00'],
    ['date' => '2026-06-20', 'start' => '09:00:00', 'end' => '18:00:00'],
];

$n = count($rids);
foreach ($slots as $i => $s) {
    $rid = $rids[$i % $n];
    $r   = DailySchedule::create([
        'restaurant_id'       => $rid,
        'date'                => $s['date'],
        'order_start_date'    => '2026-06-15',
        'order_start'         => $s['start'],
        'order_deadline_date' => '2026-06-15',
        'order_deadline'      => $s['end'],
    ]);
    $name = Restaurant::find($rid)->name;
    echo "  用餐日 {$s['date']}  [{$name}]  訂餐 {$s['start']} ~ {$s['end']}\n";
}

echo "\n[OK] 5 筆可訂餐排程已建立（14:40 時 isOrderable = true）\n";