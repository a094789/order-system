<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\BalanceReport;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** 儲值餘額明細 */
class BalanceController extends Controller
{
    public function index(Request $request)
    {
        return view('admin.balances.index', $this->report($request));
    }

    public function print(Request $request)
    {
        return view('admin.balances.print', $this->report($request));
    }

    private function report(Request $request): array
    {
        $data = $request->validate(['date' => 'nullable|date_format:Y-m-d']);
        $date = isset($data['date']) ? Carbon::createFromFormat('Y-m-d', $data['date'])->startOfDay() : today();
        $date = $date->min(today());
        $rows = BalanceReport::rows($date);

        return [
            'date' => $date,
            'rows' => $rows,
            'totals' => BalanceReport::totals($rows),
            'dayLabel' => $date->isToday() ? '今日' : '當日',
        ];
    }
}
