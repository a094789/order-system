<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Rules\StrongPassword;
use App\Models\DailySchedule;
use App\Models\Order;
use App\Models\User;
use App\Models\WalletTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->input('search');
        $status = $request->input('status', '');
        $role   = $request->input('role', '');

        $query = User::query();

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%')
                  ->orWhere('email', 'like', '%' . $search . '%');
            });
        }
        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }
        if ($role === 'admin') {
            $query->where('role', 'admin');
        } elseif ($role === 'user') {
            $query->where('role', '!=', 'admin');
        }

        $perPage    = in_array((int) $request->input('per_page'), [10, 20, 50, 100]) ? (int) $request->input('per_page') : 10;
        $perPageAll = $request->input('per_page') === 'all';

        $users = $perPageAll
            ? $query->orderBy('role')->orderBy('name')->get()
            : $query->orderBy('role')->orderBy('name')->paginate($perPage)->withQueryString();

        return view('admin.users.index', compact('users', 'search', 'status', 'role', 'perPage', 'perPageAll'));
    }


    public function edit(User $user)
    {
        return view('admin.users.edit', compact('user'));
    }

    public function update(Request $request, User $user)
    {
        $rules = [
            'name'  => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
        ];

        if ($request->filled('password')) {
            $rules['password'] = ['required', 'confirmed', new StrongPassword()];
        }

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput()->with('edit_user_id', $user->id);
        }

        $data = ['name' => $request->name, 'email' => $request->email];
        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        $user->update($data);

        return redirect()->route('admin.users.index')
            ->with('success', "已更新用戶「{$user->name}」的資料。");
    }
    public function toggleActive(User $user)
    {
        if ($user->id === auth()->id()) {
            abort(403);
        }

        $user->update(['is_active' => !$user->is_active]);

        $msg = $user->is_active ? '帳號已啟用。' : '帳號已停用。';
        return redirect()->route('admin.users.index')->with('success', $msg);
    }

    public function toggleRole(User $user)
    {
        if ($user->id === auth()->id()) {
            abort(403);
        }

        $user->update(['role' => $user->role === 'admin' ? 'user' : 'admin']);

        return redirect()->route('admin.users.index')->with('success', '角色已更新。');
    }

    public function proxyOrder(User $user)
    {
        $schedules = DailySchedule::with('restaurant')
            ->whereRaw("COALESCE(order_deadline_date, date) >= ?", [today()])
            ->get()
            ->filter(fn($s) => $s->isOrderable());

        return view('admin.users.proxy-order', compact('user', 'schedules'));
    }

    public function proxyOrderShow(User $user, DailySchedule $schedule)
    {
        if (!$schedule->isOrderable()) {
            return redirect()->route('admin.users.proxy-order', $user)
                ->withErrors(['message' => '目前不在訂餐時間內。']);
        }

        $menuItems = $schedule->restaurant->menuItems()->where('is_active', true)->get();

        return view('admin.users.proxy-order-form', compact('user', 'schedule', 'menuItems'));
    }

    public function storeProxyOrder(Request $request, User $user)
    {
        $request->validate([
            'schedule_id' => 'required|exists:daily_schedules,id',
            'items' => 'required|array',
            'items.*' => 'nullable|integer|min:0',
            'note' => 'nullable|string|max:500',
        ]);

        $schedule = DailySchedule::findOrFail($request->schedule_id);

        if (!$schedule->isOrderable()) {
            return back()->withErrors(['message' => '目前不在訂餐時間內。']);
        }

        $menuItems = $schedule->restaurant->menuItems()->where('is_active', true)->get()->keyBy('id');
        $lines = [];

        foreach ($request->items as $itemId => $qty) {
            $qty = (int)$qty;
            if ($qty <= 0) continue;
            if (!isset($menuItems[$itemId])) continue;

            $item = $menuItems[$itemId];
            $lines[] = [
                'menu_item_id' => $item->id,
                'item_name' => $item->name,
                'quantity' => $qty,
                'unit_price' => $item->price,
                'subtotal' => bcmul((string)$item->price, (string)$qty, 2),
            ];
        }

        if (empty($lines)) {
            return back()->withErrors(['message' => '請至少選擇一項餐點。']);
        }

        $total = array_sum(array_column($lines, 'subtotal'));

        if (bccomp((string)$user->balance, (string)$total, 2) < 0) {
            return back()->withErrors(['message' => '該用戶錢包餘額不足。']);
        }

        DB::transaction(function () use ($user, $schedule, $lines, $total, $request) {
            $order = Order::create([
                'user_id' => $user->id,
                'daily_schedule_id' => $schedule->id,
                'total_amount' => $total,
                'note' => $request->note,
                'proxy_admin_id' => auth()->id(),
                'status' => 'confirmed',
            ]);

            foreach ($lines as $line) {
                $order->items()->create($line);
            }

            $user->balance = bcsub((string)$user->balance, (string)$total, 2);
            $user->save();

            WalletTransaction::create([
                'user_id' => $user->id,
                'amount' => -$total,
                'type' => 'deduction',
                'note' => '代訂餐扣款：' . $schedule->restaurant->name . '（' . $schedule->date->format('m/d') . '）',
                'created_by' => auth()->id(),
            ]);
        });

        return redirect()->route('admin.users.index')->with('success', '代訂餐成功！');
    }
}