<?php

namespace App\Http\Controllers;

use App\Support\Csv;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class WalletController extends Controller
{
    private const TYPES = ['topup' => '儲值', 'deduction' => '扣款', 'refund' => '退款', 'adjustment' => '調整'];

    public function index(Request $request)
    {
        $user  = auth()->user();
        $query = $this->filtered($request);

        $dateFrom = $request->input('date_from', '');
        $dateTo   = $request->input('date_to', '');
        $type     = $request->input('type', '');

        $perPage    = in_array((int) $request->input('per_page'), [10, 20, 50]) ? (int) $request->input('per_page') : 10;
        $perPageAll = $request->input('per_page') === 'all';

        $transactions = $perPageAll
            ? $query->latest()->get()
            : $query->latest()->paginate($perPage)->withQueryString();

        return view('wallet.index', compact('user', 'transactions', 'dateFrom', 'dateTo', 'type', 'perPage', 'perPageAll'));
    }

    /** 匯出自己的交易明細，套用畫面上目前的篩選 */
    public function export(Request $request): StreamedResponse
    {
        $rows = $this->filtered($request)->latest()->latest('id')->get()->map(fn ($t) => [
            $t->created_at->format('Y-m-d H:i'),
            self::TYPES[$t->type] ?? '調整',
            (float) $t->amount,
            (string) $t->note,
            $t->creator?->name ?? '',
        ]);

        return Csv::download('wallet-'.today()->format('Ymd').'.csv', ['時間', '類型', '金額', '說明', '操作人'], $rows);
    }

    /** 自己的交易，依日期與類型篩選 */
    private function filtered(Request $request): HasMany
    {
        return auth()->user()->walletTransactions()->with('creator')
            ->when($request->input('date_from'), fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($request->input('date_to'), fn ($q, $d) => $q->whereDate('created_at', '<=', $d))
            ->when($request->input('type'), fn ($q, $t) => $q->where('type', $t));
    }
}