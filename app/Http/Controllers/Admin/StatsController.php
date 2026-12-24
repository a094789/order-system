<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DailySchedule;
use App\Models\Order;
use App\Models\Restaurant;
use App\Support\Csv;
use App\Support\OrderStats;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StatsController extends Controller
{
    public const PRESETS = [
        'all' => '餐廳新增至今',
        'this_year' => '今年',
        'custom' => '自訂範圍',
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
            'byRestaurant' => $stats->restaurants($orders),
            'topItems' => $stats->topItems($orders),
            'drinks' => $stats->drinkPreferences($orders),
        ]);
    }

    /** 匯出期間內的訂單明細 */
    public function export(Request $request): StreamedResponse
    {
        [$stats, $filters] = $this->stats($request);
        $orders = $stats->orders()->sortBy(fn (Order $o) => [$o->dailySchedule->date->timestamp, $o->id]);
        $filename = 'orders-'.$filters['from'].'_'.$filters['to'].'.csv';

        $rows = $orders->flatMap(fn (Order $order) => $order->items->map(fn ($item) => [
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
        ]));

        return Csv::download($filename, ['用餐日', '餐廳', '個人訂單編號', '用戶', '品項', '甜度', '冰塊', '加料', '單價', '數量', '小計', '備註', '代訂', '下單時間', '付款方式', '訂單編號'], $rows);
    }

    /** @return array{0: OrderStats, 1: array} */
    private function stats(Request $request): array
    {
        $request->validate(['restaurant_id' => 'nullable|integer', 'from' => 'nullable|date_format:Y-m-d', 'to' => 'nullable|date_format:Y-m-d']);
        $restaurantId = $request->integer('restaurant_id') ?: null;
        // 舊網址的「本月」等期間已經拿掉，一律當成預設
        $preset = array_key_exists((string) $request->input('preset'), self::PRESETS) ? $request->input('preset') : 'all';

        $to = today();
        $from = $preset === 'this_year' ? $to->copy()->startOfYear() : $this->since($restaurantId);
        if ($preset === 'custom') {
            // 沒選的那一端用預設：開始＝餐廳新增那天，結束＝今天
            $from = $request->date('from') ?? $from;
            $to = $request->date('to') ?? $to;
            [$from, $to] = $from->lte($to) ? [$from, $to] : [$to, $from];
        }

        return [new OrderStats($from, $to, $restaurantId, compareLastYear: $preset === 'this_year'), [
            'preset' => $preset,
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'restaurant_id' => $restaurantId,
        ]];
    }

    /** 餐廳新增的日期（全部餐廳取最早的）；有更早的用餐日就從那天算，訂單才不會漏掉 */
    private function since(?int $restaurantId): Carbon
    {
        $created = Restaurant::withTrashed()->when($restaurantId, fn ($q) => $q->whereKey($restaurantId))->min('created_at');
        $firstMeal = DailySchedule::withTrashed()->when($restaurantId, fn ($q) => $q->where('restaurant_id', $restaurantId))->min('date');

        return collect([$created, $firstMeal, today()])->filter()->map(fn ($d) => Carbon::parse($d)->startOfDay())->min();
    }
}
