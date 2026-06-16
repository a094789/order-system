<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\WalletTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WalletController extends Controller
{
    public function index(Request $request)
    {
        $users = User::where('is_active', true)->orderBy('role')->orderBy('name')->get();

        $usersJson = $users->map(fn($u) => [
            'id' => $u->id,
            'name' => $u->name,
            'email' => $u->email,
            'role' => $u->role,
            'balance' => $u->balance,
        ])->values()->all();

        $query = WalletTransaction::with(['user', 'creator']);

        if ($search = $request->input('search')) {
            $query->whereHas('user', function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%')
                  ->orWhere('email', 'like', '%' . $search . '%');
            });
        }

        $dateFrom = $request->input('date_from', '');
        $dateTo   = $request->input('date_to', '');
        if ($dateFrom) $query->whereDate('created_at', '>=', $dateFrom);
        if ($dateTo)   $query->whereDate('created_at', '<=', $dateTo);

        $perPage = in_array((int) $request->input('per_page'), [10, 20, 50, 100]) ? (int) $request->input('per_page') : 10;
        $perPageAll = $request->input('per_page') === 'all';

        $transactions = $perPageAll
            ? $query->latest()->get()
            : $query->latest()->paginate($perPage)->withQueryString();

        return view('admin.wallet.index', compact('users', 'usersJson', 'transactions', 'search', 'dateFrom', 'dateTo', 'perPage', 'perPageAll'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'user_id' => 'required|exists:users,id',
            'amount' => 'required|numeric|not_in:0',
            'note' => 'nullable|string|max:500',
        ]);

        $user = User::findOrFail($data['user_id']);
        $amount = $data['amount'];

        if (bccomp($amount, '0', 2) < 0) {
            $newBalance = bcadd((string)$user->balance, (string)$amount, 2);
            if (bccomp($newBalance, '0', 2) < 0) {
                return back()->withErrors(['amount' => '扣款後餘額將為負數，請確認金額。'])->withInput();
            }
        }

        DB::transaction(function () use ($user, $amount, $data) {
            $user->balance = bcadd((string)$user->balance, (string)$amount, 2);
            $user->save();

            WalletTransaction::create([
                'user_id' => $user->id,
                'amount' => $amount,
                'type' => bccomp($amount, '0', 2) >= 0 ? 'topup' : 'adjustment',
                'note' => $data['note'] ?? null,
                'created_by' => auth()->id(),
            ]);
        });

        return redirect()->route('admin.wallet.index')->with('success', '儲值操作已完成。');
    }
}