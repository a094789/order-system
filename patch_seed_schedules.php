<?php
require '/var/www/order-system/vendor/autoload.php';
$app = require '/var/www/order-system/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\DailySchedule;
use App\Models\Restaurant;
use Carbon\Carbon;

// 取得實際 restaurant IDs
$rids = Restaurant::pluck('id')->values()->toArray();
if (empty($rids)) { die("No restaurants found. Please seed first.\n"); }

// 今天 2026-06-15，建立跨越前後的排程，共 15 筆
$schedules = [
    // 過去（有歷史紀錄用）
    ['days' => -7,  'start' => '09:00', 'end' => '10:30'],
    ['days' => -6,  'start' => '08:30', 'end' => '10:00'],
    ['days' => -5,  'start' => '09:00', 'end' => '10:30'],
    ['days' => -4,  'start' => '09:30', 'end' => '11:00'],
    ['days' => -3,  'start' => '09:00', 'end' => '10:30'],
    ['days' => -2,  'start' => '08:30', 'end' => '10:00'],
    ['days' => -1,  'start' => '09:00', 'end' => '10:30'],
    // 今天（目前截止已過）
    ['days' =>  0,  'start' => '07:00', 'end' => '09:00'],
    // 未來（可以訂餐）
    ['days' =>  1,  'start' => '09:00', 'end' => '11:00'],
    ['days' =>  2,  'start' => '09:00', 'end' => '10:30'],
    ['days' =>  3,  'start' => '08:30', 'end' => '10:00'],
    ['days' =>  4,  'start' => '09:00', 'end' => '11:00'],
    ['days' =>  5,  'start' => '09:00', 'end' => '10:30'],
    ['days' =>  7,  'start' => '09:00', 'end' => '10:30'],
    ['days' =>  8,  'start' => '08:30', 'end' => '10:00'],
];

$today = Carbon::parse('2026-06-15');
$count = count($rids);

foreach ($schedules as $i => $s) {
    $date = $today->copy()->addDays($s['days']);
    $rid  = $rids[$i % $count];
    DailySchedule::create([
        'restaurant_id'  => $rid,
        'date'           => $date->format('Y-m-d'),
        'order_start'    => $s['start'] . ':00',
        'order_deadline' => $s['end']   . ':00',
    ]);
    $r = Restaurant::find($rid);
    echo "  [{$date->format('Y-m-d')}] {$r->name}  訂餐 {$s['start']}~{$s['end']}\n";
}

echo "\nDone: " . count($schedules) . " schedules created.\n";