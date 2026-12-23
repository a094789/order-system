<?php

namespace App\Http\Controllers;

use App\Models\DailySchedule;
use App\Models\Order;
use App\Exceptions\InsufficientBalanceException;
use App\Support\OrderLineBuilder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $query = auth()->user()->orders()
            ->with(['dailySchedule.restaurant', 'items', 'proxyAdmin']);

        if ($request->filled('restaurant_id')) {
            $query->whereHas('dailySchedule', fn($q) => $q->where('restaurant_id', $request->restaurant_id));
        }
        if ($request->filled('date_from')) {
            $query->whereHas('dailySchedule', fn($q) => $q->whereDate('date', '>=', $request->date_from));
        }
        if ($request->filled('date_to')) {
            $query->whereHas('dailySchedule', fn($q) => $q->whereDate('date', '<=', $request->date_to));
        }

        $perPage    = in_array((int) $request->input('per_page'), [10, 20, 50]) ? (int) $request->input('per_page') : 10;
        $perPageAll = $request->input('per_page') === 'all';

        $orders = $perPageAll
            ? $query->latest()->get()
            : $query->latest()->paginate($perPage)->withQueryString();

        $restaurants = \App\Models\Restaurant::whereHas('dailySchedules', function ($q) {
            $q->whereHas('orders', fn($q2) => $q2->where('user_id', auth()->id()));
        })->orderBy('name')->get();

        $restaurantId = $request->input('restaurant_id', '');
        $dateFrom     = $request->input('date_from', '');
        $dateTo       = $request->input('date_to', '');

        return view('orders.index', compact('orders', 'restaurants', 'restaurantId', 'dateFrom', 'dateTo', 'perPage', 'perPageAll'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'schedule_id' => 'required|exists:daily_schedules,id',
            'note' => 'nullable|string|max:20',
            ...OrderLineBuilder::rules(),
        ]);

        $schedule = DailySchedule::findOrFail($request->schedule_id);

        if (!$schedule->isOrderable()) {
            return back()->withErrors(['message' => '目前不在訂餐時間內。']);
        }

        ['lines' => $lines, 'total' => $total] = OrderLineBuilder::build($schedule, $request->input('lines'));

        if (empty($lines)) {
            return back()->withErrors(['message' => '請至少選擇一項餐點。']);
        }
        $user = auth()->user();

        try {
            DB::transaction(function () use ($user, $schedule, $lines, $total, $request) {
                $order = Order::create([
                    'user_id' => $user->id,
                    'daily_schedule_id' => $schedule->id,
                    'total_amount' => $total,
                    'note' => $request->note,
                    'status' => Order::STATUS_CONFIRMED,
                ]);

                foreach ($lines as $line) {
                    $order->items()->create($line);
                }

                $schedule->adjustWallet($user->id, bcmul($total, '-1', 2), 'deduction',
                    '訂餐扣款：'.$schedule->restaurant->name.'（'.$schedule->date->format('m/d').'）', $user->id);
            });
        } catch (InsufficientBalanceException) {
            return back()->withErrors(['message' => '錢包餘額不足，請聯絡管理員儲值。']);
        }

        return redirect()->route('orders.index')->with('success', $schedule->pay_separately ? '訂餐成功！這筆不會從錢包扣款，請另外付款。' : '訂餐成功！');
    }

    public function edit(Order $order)
    {
        if ($order->user_id !== auth()->id()) {
            abort(403);
        }

        if ($order->proxy_admin_id) {
            return back()->withErrors(['message' => '代訂餐訂單不可自行修改。']);
        }

        if ($order->isCancelled()) {
            return redirect()->route('orders.index')->withErrors(['message' => '這筆訂單已取消，無法修改。']);
        }

        $schedule = $order->dailySchedule;

        if (!$schedule->isOrderable()) {
            return back()->withErrors(['message' => '已超過可修改時間。']);
        }

        $menuItems = $schedule->restaurant->menuItems()->where('is_active', true)->get();
        $formConfig = OrderLineBuilder::formConfig($menuItems, $order->items);
        $notices = OrderLineBuilder::editNotices($menuItems, $order->items);

        return view('orders.edit', compact('order', 'schedule', 'menuItems', 'formConfig', 'notices'));
    }

    public function update(Request $request, Order $order)
    {
        if ($order->user_id !== auth()->id()) {
            abort(403);
        }

        if ($order->proxy_admin_id) {
            return back()->withErrors(['message' => '代訂餐訂單不可自行修改。']);
        }

        if ($order->isCancelled()) {
            return redirect()->route('orders.index')->withErrors(['message' => '這筆訂單已取消，無法修改。']);
        }

        $schedule = $order->dailySchedule;

        if (!$schedule->isOrderable()) {
            return back()->withErrors(['message' => '已超過可修改時間。']);
        }

        $request->validate([
            'note' => 'nullable|string|max:20',
            ...OrderLineBuilder::rules(),
        ]);

        ['lines' => $lines, 'total' => $newTotal] = OrderLineBuilder::build($schedule, $request->input('lines'), $order->items);

        if (empty($lines)) {
            return back()->withErrors(['message' => '請至少選擇一項餐點。']);
        }
        $user = auth()->user();

        try {
            DB::transaction(function () use ($user, $order, $schedule, $lines, $newTotal, $request) {
                // 鎖住訂單，用最新的金額計算差額，避免同時修改造成重複扣退款
                $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
                if ($order->isCancelled()) {
                    throw new \RuntimeException('cancelled');
                }
                $diff = bcsub((string) $newTotal, (string) $order->total_amount, 2);

                $order->items()->delete();
                foreach ($lines as $line) {
                    $order->items()->create($line);
                }
                $order->total_amount = $newTotal;
                $order->note = $request->note;
                $order->save();

                // 補扣算扣款、退回算退款；adjustment 只留給管理員手動調整
                $schedule->adjustWallet($user->id, bcmul($diff, '-1', 2), bccomp($diff, '0', 2) > 0 ? 'deduction' : 'refund',
                    '修改訂單調整：'.$schedule->restaurant->name.'（'.$schedule->date->format('m/d').'）', $user->id);
            });
        } catch (InsufficientBalanceException) {
            return back()->withErrors(['message' => '錢包餘額不足以支付差額。']);
        } catch (\RuntimeException $e) {
            if ($e->getMessage() !== 'cancelled') {
                throw $e;
            }
            return redirect()->route('orders.index')->withErrors(['message' => '這筆訂單已取消，無法修改。']);
        }

        return redirect()->route('orders.index')->with('success', '訂單已更新！');
    }

    /** 使用者在截止前取消自己的訂單，全額退回錢包（另外支付的不退款） */
    public function cancel(Order $order)
    {
        if ($order->user_id !== auth()->id()) {
            abort(403);
        }

        if ($order->proxy_admin_id) {
            return back()->withErrors(['message' => '代訂餐訂單請聯絡管理員取消。']);
        }

        if (! $order->dailySchedule->isOrderable()) {
            return back()->withErrors(['message' => '已超過可取消時間，請聯絡管理員。']);
        }

        if (! $order->cancelAndRefund(auth()->id())) {
            // 例如開兩個分頁各按一次取消，或管理員已先取消：不重複退款，也不要說「已退回」
            return redirect()->route('orders.index')->with('success', $order->isPaidSeparately()
                ? '這筆訂單先前已取消。'
                : '這筆訂單先前已取消，款項已退回過，不會重複退款。');
        }

        return redirect()->route('orders.index')->with('success', $order->isPaidSeparately() ? '訂單已取消。' : '訂單已取消，款項已退回錢包。');
    }
}
