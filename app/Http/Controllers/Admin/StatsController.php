<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Restaurant;
use App\Support\OrderStats;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StatsController extends Controller
{
    public const PRESETS = [
        'this_week' => '本週',
        'this_month' => '本月',
        'last_month' => '上個月',
        'last_30' => '最近 30 天',
        'this_year' => '今年',
        'custom' => '自訂',
    ];

    public function index(Request $request)
    {
        [$stats, $filters] = $this->stats($request);
        $orders = $stats->orders();

        return view('admin.stats.index', [
            'filters' => $filters,
            'presets' => self::PRESETS,
            'restaurants' => Restaurant::withTrashed()->orderBy('name')->get(['id', 'name', 'deleted_at']),
            'summary' => $stats->summary($orders),
            'daily' => $stats->daily($orders),
            'byRestaurant' => $stats->restaurants($orders),
            'topItems' => $stats->topItems($orders),
            'drinks' => $stats->drinkPreferences($orders),
            'users' => $stats->users($orders),
            'wallet' => $stats->wallet(),
            'times' => $stats->orderTimes($orders),
        ]);
    }

    /** 匯出期間內的訂單明細（UTF-8 BOM，Excel 可直接開啟） */
    public function export(Request $request): StreamedResponse
    {
        [$stats, $filters] = $this->stats($request);
        $orders = $stats->orders()->sortBy(fn (Order $o) => [$o->dailySchedule->date->timestamp, $o->id]);
        $filename = 'orders-'.$filters['from'].'_'.$filters['to'].'.csv';

        return response()->streamDownload(function () use ($orders) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['用餐日', '餐廳', '個人訂單編號', '用戶', '品項', '甜度', '冰塊', '加料', '單價', '數量', '小計', '備註', '代訂', '下單時間', '付款方式', '訂單編號']);
            foreach ($orders as $order) {
                foreach ($order->items as $item) {
                    fputcsv($out, [
                        $order->dailySchedule->date->format('Y-m-d'),
                        $order->dailySchedule->restaurant->name ?? '',
                        $order->id,
                        $order->user->name ?? '',
                        $item->displayName(),
                        $item->sugar,
                        $item->ice,
                        collect($item->toppings ?? [])->pluck('name')->implode('、'),
                        (float) $item->unit_price,
                        $item->quantity,
                        (float) bcmul((string) $item->unit_price, (string) $item->quantity, 2),
                        $order->note,
                        $order->proxy_admin_id ? '是' : '',
                        $order->created_at->format('Y-m-d H:i'),
                        $order->isPaidSeparately() ? '另外支付' : '錢包',
                        $order->dailySchedule->number,
                    ]);
                }
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** @return array{0: OrderStats, 1: array} */
    private function stats(Request $request): array
    {
        $data = $request->validate([
            'preset' => 'nullable|in:'.implode(',', array_keys(self::PRESETS)),
            'from' => 'nullable|date',
            'to' => 'nullable|date',
            'restaurant_id' => 'nullable|integer',
        ]);

        $preset = $data['preset'] ?? 'this_month';
        $today = today();
        [$from, $to] = match ($preset) {
            'this_week' => [$today->copy()->startOfWeek(), $today->copy()->endOfWeek()],
            'last_month' => [$today->copy()->subMonthNoOverflow()->startOfMonth(), $today->copy()->subMonthNoOverflow()->endOfMonth()],
            'last_30' => [$today->copy()->subDays(29), $today->copy()],
            'this_year' => [$today->copy()->startOfYear(), $today->copy()->endOfYear()],
            'custom' => [
                Carbon::parse($data['from'] ?? $today->copy()->startOfMonth())->startOfDay(),
                Carbon::parse($data['to'] ?? $today)->startOfDay(),
            ],
            default => [$today->copy()->startOfMonth(), $today->copy()->endOfMonth()],
        };
        $from = $from->startOfDay();
        $to = $to->startOfDay();

        if ($to->lt($from)) {
            [$from, $to] = [$to, $from];
        }
        if ($from->diffInDays($to) > 366) {
            $from = $to->copy()->subDays(366);
        }

        $restaurantId = isset($data['restaurant_id']) ? (int) $data['restaurant_id'] : null;

        return [new OrderStats($from, $to, $restaurantId), [
            'preset' => $preset,
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'restaurant_id' => $restaurantId,
        ]];
    }
}
