<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Rules\StrongPassword;
use App\Models\DailySchedule;
use App\Models\Order;
use App\Models\User;
use App\Exceptions\InsufficientBalanceException;
use App\Support\OrderLineBuilder;
use App\Support\OrderWriter;
use Illuminate\Http\Request;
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

        // 名稱用自然排序（同事2 在 同事10 前面）；MariaDB 有 NATURAL_SORT_KEY，其他資料庫照一般排序
        $query->orderBy('role');
        $connection = $query->getConnection();
        if ($connection instanceof \Illuminate\Database\MySqlConnection && $connection->isMaria()) {
            $query->orderByRaw('NATURAL_SORT_KEY(name)');
        } else {
            $query->orderBy('name');
        }

        $users = $perPageAll
            ? $query->get()
            : $query->paginate($perPage)->withQueryString();

        return view('admin.users.index', compact('users', 'search', 'status', 'role', 'perPage', 'perPageAll'));
    }


    public function edit(User $user)
    {
        return view('admin.users.edit', compact('user'));
    }

    public function update(Request $request, User $user)
    {
        // 學校帳號的姓名、信箱由學校提供，也不能設定本機密碼
        abort_if($user->isSso(), 403);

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
        $schedules = DailySchedule::with('restaurant')->withAvailableRestaurant()
            ->whereRaw("COALESCE(order_deadline_date, date) >= ?", [today()])
            ->get()
            ->filter(fn($s) => $s->isOrderable());
        $ordered = Order::summariesFor($user->id, $schedules->pluck('id'));

        return view('admin.users.proxy-order', compact('user', 'schedules', 'ordered'));
    }

    public function proxyOrderShow(User $user, DailySchedule $schedule)
    {
        if (!$schedule->isOrderable()) {
            return redirect()->route('admin.users.proxy-order', $user)
                ->withErrors(['message' => '目前不在訂餐時間內。']);
        }

        $menuItems = $schedule->restaurant->menuItems()->where('is_active', true)->get();
        // 已經點過就帶出原本那筆來修改（每張訂單一人一筆）
        $order = Order::activeFor($user->id, $schedule->id);
        $formConfig = OrderLineBuilder::formConfig($menuItems, $order?->items ?? []);
        $notices = $order ? OrderLineBuilder::editNotices($menuItems, $order->items) : [];

        return view('admin.users.proxy-order-form', compact('user', 'schedule', 'menuItems', 'formConfig', 'order', 'notices'));
    }

    public function storeProxyOrder(Request $request, User $user)
    {
        $request->validate([
            'schedule_id' => 'required|exists:daily_schedules,id',
            'order_id' => 'nullable|integer', // 修改時：表單帶出的是哪一筆
            'note' => 'nullable|string|max:500',
            ...OrderLineBuilder::rules(),
        ]);

        $schedule = DailySchedule::findOrFail($request->schedule_id);

        if (!$schedule->isOrderable()) {
            return back()->withErrors(['message' => '目前不在訂餐時間內。']);
        }

        // 開著表單的期間，對方自己點了或取消了：重新帶出最新內容，不要蓋掉
        $order = Order::activeFor($user->id, $schedule->id);
        $changed = fn () => redirect()->route('admin.users.proxy-order.show', [$user, $schedule])
            ->withErrors(['message' => "{$user->name} 的訂單剛才有變動，已帶出最新內容，請確認後再送出。"]);
        if ($order?->id !== ($request->filled('order_id') ? $request->integer('order_id') : null)) {
            return $changed();
        }
        // 本人之後還能修改自己點的，備註要維持本人的字數上限
        if ($order && ! $order->proxy_admin_id) {
            $request->validate(['note' => 'nullable|string|max:20']);
        }

        $built = OrderLineBuilder::build($schedule, $request->input('lines'), $order?->items ?? []);

        if (empty($built['lines'])) {
            return back()->withErrors(['message' => '請至少選擇一項餐點。']);
        }

        try {
            $saved = $order
                ? OrderWriter::update($order, $built, $request->note, auth()->id())
                : OrderWriter::create($schedule, $user, $built, $request->note, auth()->id());
        } catch (InsufficientBalanceException) {
            return back()->withErrors(['message' => '該用戶錢包餘額不足。']);
        }
        if (! $saved) {
            return $changed();
        }
        if ($order) {
            return redirect()->route('admin.users.index')->with('success', "已修改 {$user->name} 的訂單。");
        }

        return redirect()->route('admin.users.index')->with('success', '代訂餐成功！');
    }
}