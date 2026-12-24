<?php

namespace App\Http\Controllers;

use App\Models\DailySchedule;
use App\Models\Order;
use App\Models\Restaurant;
use App\Exceptions\InsufficientBalanceException;
use App\Support\OrderLineBuilder;
use App\Support\OrderWriter;
use Illuminate\Http\Request;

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

        // 點過的餐廳都列出來：包含點餐已取消、整張訂單或餐廳已刪除的，才和下面的清單一致
        $restaurants = Restaurant::withTrashed()
            ->whereIn('id', DailySchedule::withTrashed()->select('restaurant_id')->whereIn('id', auth()->user()->orders()->select('daily_schedule_id')))
            ->orderBy('name')->get();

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

        if ($existing = Order::activeFor(auth()->id(), $schedule->id)) {
            return $this->alreadyOrdered($existing);
        }

        $built = OrderLineBuilder::build($schedule, $request->input('lines'));

        if (empty($built['lines'])) {
            return back()->withErrors(['message' => '請至少選擇一項餐點。']);
        }

        try {
            if (! OrderWriter::create($schedule, auth()->user(), $built, $request->note)) {
                return $this->alreadyOrdered(Order::activeFor(auth()->id(), $schedule->id));
            }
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

        return view('menu.show', [...MenuController::pageData($schedule, $order), 'fromOrders' => true]);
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

        $built = OrderLineBuilder::build($schedule, $request->input('lines'), $order->items);

        if (empty($built['lines'])) {
            return back()->withErrors(['message' => '請至少選擇一項餐點。']);
        }

        try {
            if (! OrderWriter::update($order, $built, $request->note, auth()->id())) {
                return redirect()->route('orders.index')->withErrors(['message' => '這筆訂單已取消，無法修改。']);
            }
        } catch (InsufficientBalanceException) {
            return back()->withErrors(['message' => '錢包餘額不足以支付差額。']);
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

    /** 每張訂單一人一筆：已經點過就回到點餐頁，帶出原本的內容讓他修改 */
    private function alreadyOrdered(Order $order)
    {
        return redirect()->route('menu.show', $order->daily_schedule_id)->withErrors(['message' => $order->proxy_admin_id
            ? '管理員已經幫你代訂這間了，要修改請聯絡管理員。'
            : '你已經點過這間了，剛才送出的內容沒有加入。請直接修改下面的訂單。']);
    }
}
