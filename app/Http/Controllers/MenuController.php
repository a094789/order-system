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

    public function show(DailySchedule $schedule)
    {
        $deadlineDate = $schedule->order_deadline_date ?? $schedule->date;
        if ($deadlineDate->lt(today())) {
            abort(404);
        }

        $schedule->load(['restaurant', 'images']);
        $menuItems = $schedule->restaurant->menuItems()->where('is_active', true)->get();

        $formConfig = \App\Support\OrderLineBuilder::formConfig($menuItems);

        return view('menu.show', compact('schedule', 'menuItems', 'formConfig'));
    }
}