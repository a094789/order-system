<?php

namespace App\Http\Controllers;

use App\Models\DailySchedule;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class MenuController extends Controller
{
    private const DAYS_PER_LOAD = 7;

    public function index()
    {
        $endDate = today()->addDays(self::DAYS_PER_LOAD - 1);

        $schedules = DailySchedule::with('restaurant')
            ->whereRaw("COALESCE(order_deadline_date, date) >= ?", [today()])
            ->whereDate('date', '<=', $endDate)
            ->orderBy('date')
            ->orderBy('order_start')
            ->get()
            ->groupBy(fn($s) => $s->date->format('Y-m-d'));

        $hasMore = DailySchedule::whereRaw("COALESCE(order_deadline_date, date) >= ?", [today()])
            ->whereDate('date', '>', $endDate)
            ->exists();

        $lastDate = $endDate->format('Y-m-d');

        return view('menu.index', compact('schedules', 'hasMore', 'lastDate'));
    }

    public function more(Request $request)
    {
        $after = $request->input('after');
        $afterDate = Carbon::parse($after);
        $endDate = $afterDate->copy()->addDays(self::DAYS_PER_LOAD - 1);

        $schedules = DailySchedule::with('restaurant')
            ->whereRaw("COALESCE(order_deadline_date, date) >= ?", [today()])
            ->whereDate('date', '>', $afterDate)
            ->whereDate('date', '<=', $endDate)
            ->orderBy('date')
            ->orderBy('order_start')
            ->get()
            ->groupBy(fn($s) => $s->date->format('Y-m-d'));

        $hasMore = DailySchedule::whereRaw("COALESCE(order_deadline_date, date) >= ?", [today()])
            ->whereDate('date', '>', $endDate)
            ->exists();

        $lastDate = $endDate->format('Y-m-d');

        return response()->json([
            'html' => view('menu.partials.schedule-groups', compact('schedules'))->render(),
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
            'html' => view('menu.partials.schedule-groups', compact('schedules'))->render(),
            'hasMore' => $oldest !== null && $base()->whereDate('date', '<', $oldest)->exists(),
            'before' => $oldest,
        ]);
    }

    /** 已截止的排程也可以看菜單（唯讀） */
    public function show(DailySchedule $schedule)
    {
        $schedule->load(['restaurant', 'images']);
        $menuItems = $schedule->restaurant->menuItems()->where('is_active', true)->get();

        $formConfig = \App\Support\OrderLineBuilder::formConfig($menuItems);

        return view('menu.show', compact('schedule', 'menuItems', 'formConfig'));
    }
}