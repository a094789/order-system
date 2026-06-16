<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class WalletController extends Controller
{
    public function index(Request $request)
    {
        $user  = auth()->user();
        $query = $user->walletTransactions()->with('creator');

        $dateFrom = $request->input('date_from', '');
        $dateTo   = $request->input('date_to', '');
        $type     = $request->input('type', '');

        if ($dateFrom) $query->whereDate('created_at', '>=', $dateFrom);
        if ($dateTo)   $query->whereDate('created_at', '<=', $dateTo);
        if ($type)     $query->where('type', $type);

        $perPage    = in_array((int) $request->input('per_page'), [10, 20, 50]) ? (int) $request->input('per_page') : 10;
        $perPageAll = $request->input('per_page') === 'all';

        $transactions = $perPageAll
            ? $query->latest()->get()
            : $query->latest()->paginate($perPage)->withQueryString();

        return view('wallet.index', compact('user', 'transactions', 'dateFrom', 'dateTo', 'type', 'perPage', 'perPageAll'));
    }
}