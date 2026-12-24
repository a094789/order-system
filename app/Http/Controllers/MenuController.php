<?php

namespace App\Http\Controllers;

use App\Models\DailySchedule;
use App\Models\Order;
use App\Support\OrderLineBuilder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class MenuController extends Controller
{
    private const DAYS_PER_LOAD = 7;

    public function index()
    {
        $endDate = today()->addDays(self::DAYS_PER_LOAD - 1);

        $schedules = DailySchedule::with('restaurant')->withAvailableRestaurant()
            ->whereRaw("COALESCE(order_deadline_date, date) >= ?", [today()])
            ->whereDate('date', '<=', $endDate)
            ->orderBy('date')
            ->orderBy('order_start')
            ->get()
            ->groupBy(fn($s) => $s->date->format('Y-m-d'));

        $hasMore = DailySchedule::withAvailableRestaurant()->whereRaw("COALESCE(order_deadline_date, date) >= ?", [today()])
            ->whereDate('date', '>', $endDate)
            ->exists();

        $lastDate = $endDate->format('Y-m-d');

        $myOrders = $this->myOrders($schedules);

        return view('menu.index', compact('schedules', 'hasMore', 'lastDate', 'myOrders'));
    }

    public function more(Request $request)
    {
        $after = $request->input('after');
        $afterDate = Carbon::parse($after);
        $endDate = $afterDate->copy()->addDays(self::DAYS_PER_LOAD - 1);

        $schedules = DailySchedule::with('restaurant')->withAvailableRestaurant()
            ->whereRaw("COALESCE(order_deadline_date, date) >= ?", [today()])
            ->whereDate('date', '>', $afterDate)
            ->whereDate('date', '<=', $endDate)
            ->orderBy('date')
            ->orderBy('order_start')
            ->get()
            ->groupBy(fn($s) => $s->date->format('Y-m-d'));

        $hasMore = DailySchedule::withAvailableRestaurant()->whereRaw("COALESCE(order_deadline_date, date) >= ?", [today()])
            ->whereDate('date', '>', $endDate)
            ->exists();

        $lastDate = $endDate->format('Y-m-d');

        return response()->json([
            'html' => view('menu.partials.schedule-groups', ['schedules' => $schedules, 'myOrders' => $this->myOrders($schedules)])->render(),
            'hasMore' => $hasMore,
            'lastDate' => $lastDate,
        ]);
    }

    /**
     * 已截止的排程（截止日在今天以前），由新到舊，一次載入 7 個有排程的日期。
     * 今天已截止的排程不在這裡，它們跟今天的其他排程一起出現在主列表。
     */
    public function past(Request $request)
    {
        $request->validate(['before' => 'nullable|date_format:Y-m-d']);
        $before = $request->date('before') ?? today();

        $base = fn () => DailySchedule::whereRaw('COALESCE(order_deadline_date, date) < ?', [today()->toDateString()])
            ->whereDate('date', '<', $before->toDateString());

        $dates = $base()->orderByDesc('date')->pluck('date')
            ->map(fn ($d) => $d->toDateString())->unique()->take(self::DAYS_PER_LOAD)->values();

        $schedules = $dates->isEmpty() ? collect() : $base()->with('restaurant')
            ->whereDate('date', '>=', $dates->last())
            ->orderByDesc('date')
            ->orderBy('order_start')
            ->get()
            ->groupBy(fn ($s) => $s->date->format('Y-m-d'));

        $oldest = $dates->last();

        return response()->json([
            'html' => view('menu.partials.schedule-groups', ['schedules' => $schedules, 'myOrders' => $this->myOrders($schedules)])->render(),
            'hasMore' => $oldest !== null && $base()->whereDate('date', '<', $oldest)->exists(),
            'before' => $oldest,
        ]);
    }

    /** 點餐頁：還沒點就下單，點過了就修改原本那筆；已截止的也可以看菜單（唯讀） */
    public function show(DailySchedule $schedule)
    {
        return view('menu.show', self::pageData($schedule, Order::activeFor(auth()->id(), $schedule->id)));
    }

    /** 點餐頁（menu.show）需要的資料；$order：這個人已經點的 */
    public static function pageData(DailySchedule $schedule, ?Order $order): array
    {
        $schedule->loadMissing('restaurant');
        $menuItems = $schedule->restaurant->menuItems()->where('is_active', true)->get();
        $editing = $order !== null && $order->isEditableByOwner();

        return [
            'schedule' => $schedule,
            'menuItems' => $menuItems,
            'order' => $order,
            'editing' => $editing,
            'formConfig' => OrderLineBuilder::formConfig($menuItems, $editing ? $order->items : []),
            'notices' => $editing ? OrderLineBuilder::editNotices($menuItems, $order->items) : [],
        ];
    }

    /**
     * 目前用戶在這些排程點了什麼，例如「雞腿飯×2、紅茶」；以排程 id 為 key。
     *
     * @param  \Illuminate\Support\Collection<string, \Illuminate\Support\Collection<int, DailySchedule>>  $schedules  依日期分組
     */
    private function myOrders($schedules)
    {
        return Order::summariesFor(auth()->id(), $schedules->flatten(1)->pluck('id'));
    }
}
