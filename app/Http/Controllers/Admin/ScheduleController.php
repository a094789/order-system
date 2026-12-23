<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DailySchedule;
use App\Models\Restaurant;
use App\Models\ScheduleImage;
use Carbon\Carbon;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ScheduleController extends Controller
{
    public function index(Request $request)
    {
        $dateFrom  = $request->input('date_from');
        $dateTo    = $request->input('date_to');
        $search    = $request->input('search');
        $status    = $request->input('status', '');
        $number    = trim((string) $request->input('number'));

        $sort = in_array($request->input('sort'), ['number', 'date', 'start'], true) ? $request->input('sort') : 'number';
        $dir  = $request->input('dir') === 'asc' ? 'asc' : 'desc'; // 預設新的在上面

        $query = DailySchedule::with(['restaurant', 'orders']);
        if ($sort === 'number') {
            $query->orderBy('id', $dir); // 編號依建立順序產生，和 id 同序
        } elseif ($sort === 'start') {
            $query->orderByRaw("COALESCE(order_start_date, `date`) $dir")
                  ->orderBy('order_start', $dir);
        } else {
            $query->orderBy('date', $dir)
                  ->orderBy('order_start', $dir);
        }
        if ($sort !== 'number') {
            $query->orderBy('id', $dir);
        }

        if ($dateFrom)    $query->where('date', '>=', $dateFrom);
        if ($dateTo)      $query->where('date', '<=', $dateTo);
        if ($search)      $query->whereHas('restaurant', fn($q) => $q->where('name', 'like', '%'.$search.'%'));
        if ($number !== '') $query->where('number', 'like', '%'.$number.'%');
        if ($status === 'passed') {
            $nowStr = now()->format('Y-m-d H:i:s');
            $query->whereRaw(
                "CONCAT(COALESCE(order_deadline_date, `date`), ' ', order_deadline) < ?",
                [$nowStr]
            );
        } elseif ($status === 'active') {
            $nowStr = now()->format('Y-m-d H:i:s');
            $query->whereRaw(
                "CONCAT(COALESCE(order_deadline_date, `date`), ' ', order_deadline) >= ?",
                [$nowStr]
            );
        }

        $perPage    = in_array((int) $request->input('per_page'), [10, 20, 50, 100]) ? (int) $request->input('per_page') : 10;
        $perPageAll = $request->input('per_page') === 'all';

        $schedules   = $perPageAll
            ? $query->get()
            : $query->paginate($perPage)->withQueryString();
        $restaurants = Restaurant::where('is_active', true)->orderBy('name')->get();

        return view('admin.schedules.index', compact('schedules', 'restaurants', 'dateFrom', 'dateTo', 'search', 'status', 'perPage', 'perPageAll', 'sort', 'dir', 'number'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'restaurant_id'       => 'required|exists:restaurants,id',
            'date'                => 'required|date',
            'order_start'         => 'required|date_format:H:i',
            'order_start_date'    => 'nullable|date',
            'order_deadline'      => 'required|date_format:H:i',
            'order_deadline_date' => 'nullable|date',
            'pay_separately'      => 'sometimes|boolean',
        ], [
            'restaurant_id.required' => '請選擇餐廳。',
            'restaurant_id.exists'   => '所選餐廳不存在。',
            'date.required'          => '請選擇日期。',
            'date.date'              => '日期格式不正確。',
            'order_start.required'   => '請輸入開始時間。',
            'order_start.date_format'=> '開始時間格式不正確（HH:MM）。',
            'order_deadline.required'=> '請輸入截止時間。',
            'order_deadline.date_format'=> '截止時間格式不正確（HH:MM）。',
        ]);

        $startDate    = $data['order_start_date']    ?? $data['date'];
        $deadlineDate = $data['order_deadline_date'] ?? $data['date'];
        $startAt      = Carbon::parse($startDate    . ' ' . $data['order_start']);
        $deadlineAt   = Carbon::parse($deadlineDate . ' ' . $data['order_deadline']);

        if ($deadlineAt->lte($startAt)) {
            return back()->withErrors(['order_deadline' => '截止時間必須晚於開始時間。'])->withInput();
        }

        if (!$request->boolean('force')) {
            $restaurant = Restaurant::find($data['restaurant_id']);
            $closedDays = $restaurant->closed_days ?? [];
            if (!empty($closedDays)) {
                $date = Carbon::parse($data['date']);
                $dow  = (int) $date->format('w');
                if (in_array($dow, $closedDays)) {
                    $names = ['日','一','二','三','四','五','六'];
                    return back()
                        ->with('closed_day_warning', [
                            'restaurant_name' => $restaurant->name,
                            'date'            => $date->format('Y/m/d'),
                            'day_name'        => '星期' . $names[$dow],
                        ])
                        ->withInput();
                }
            }
        }

        // 兩位管理員同時建立時可能取到同一個編號，重試就會拿到下一號
        $schedule = retry(3, fn () => DailySchedule::create($data), 50, fn ($e) => $e instanceof UniqueConstraintViolationException);

        return redirect()->route('admin.schedules.index')->with('success', "訂單 {$schedule->number} 已建立。");
    }

    public function show(DailySchedule $schedule)
    {
        $schedule->load(['restaurant', 'orders.user', 'orders.proxyAdmin', 'orders.items', 'images', 'refundsDue.user']);

        $orderCount  = $schedule->orders->count();
        $userCount   = $schedule->orders->pluck('user_id')->unique()->count();
        $totalAmount = $schedule->orders->sum('total_amount');

        return view('admin.schedules.show', compact('schedule', 'orderCount', 'userCount', 'totalAmount'));
    }

    /** 訂單統計列印單（A4），開啟後自動跳出列印視窗 */
    public function print(DailySchedule $schedule)
    {
        $schedule->load(['restaurant', 'orders.user', 'orders.items.menuItem']);

        return view('admin.schedules.print', ['schedule' => $schedule, 'items' => $schedule->itemSummary()]);
    }

    public function update(Request $request, DailySchedule $schedule)
    {
        if ($request->boolean('close_now')) {
            $schedule->update([
                'order_deadline'      => now()->format('H:i:s'),
                'order_deadline_date' => today()->format('Y-m-d'),
            ]);
            return redirect()->route('admin.schedules.show', $schedule)->with('success', '已立即截止訂餐。');
        }

        $data = $request->validate([
            'order_start'         => 'required|date_format:H:i',
            'order_start_date'    => 'nullable|date',
            'order_deadline'      => 'required|date_format:H:i',
            'order_deadline_date' => 'nullable|date',
        ]);

        $startDate    = $data['order_start_date']    ?? $schedule->date->format('Y-m-d');
        $deadlineDate = $data['order_deadline_date'] ?? $schedule->date->format('Y-m-d');

        $startAt    = Carbon::parse($startDate    . ' ' . $data['order_start']);
        $deadlineAt = Carbon::parse($deadlineDate . ' ' . $data['order_deadline']);

        if ($deadlineAt->lte($startAt)) {
            return back()->withErrors(['order_deadline' => '截止時間必須晚於開始時間。'])->withInput();
        }

        $schedule->update($data);

        return redirect()->route('admin.schedules.show', $schedule)->with('success', '訂餐時間已更新。');
    }

    public function destroy(DailySchedule $schedule)
    {
        if ($schedule->isDeadlinePassed()) {
            return redirect()->route('admin.schedules.index')
                ->withErrors(['message' => '訂餐截止後不能刪除訂單。']);
        }

        DB::transaction(function () use ($schedule) {
            $restaurantName = $schedule->restaurant->name ?? '餐廳';
            $dateLabel = $schedule->date->format('m/d');

            // 訂單不刪除，改標「已取消」並退款，使用者在「我的訂單」仍看得到
            foreach ($schedule->orders()->get() as $order) {
                $order->cancelAndRefund(auth()->id(), "整筆訂單取消退款：{$restaurantName} {$dateLabel}");
            }

            $schedule->delete();
        });

        return redirect()->route('admin.schedules.index')->with('success', $schedule->pay_separately ? '訂單已刪除，所有人的點餐都已取消。' : '訂單已刪除，所有人的點餐都已退款。');
    }

    public function storeImage(Request $request, DailySchedule $schedule)
    {
        if ($schedule->images()->count() >= 3) {
            return back()->withErrors(['image' => '最多只能上傳 3 張菜單圖片。']);
        }

        $request->validate(['image' => 'required|file|mimes:jpg,jpeg,png,webp|max:5120']);

        $schedule->images()->create([
            'image_path' => $request->file('image')->store('schedule-menus', 'public'),
            'sort_order' => $schedule->images()->count(),
        ]);

        return back()->with('success', '菜單圖片已上傳。');
    }

    public function destroyImage(DailySchedule $schedule, ScheduleImage $image)
    {
        Storage::disk('public')->delete($image->image_path);
        $image->delete();

        return back()->with('success', '圖片已刪除。');
    }

    /** 另外支付：標記已收款（記下當時金額），或取消標記／確認已退還 */
    public function setPaid(Request $request, \App\Models\Order $order)
    {
        abort_unless($order->isPaidSeparately(), 404);
        $paid = $request->boolean('paid');

        DB::transaction(function () use ($order, $paid) {
            $order = \App\Models\Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            $order->paid_amount = $paid && ! $order->isCancelled() ? $order->total_amount : null;
            $order->save();
        });

        return redirect()->route('admin.schedules.show', $order->dailySchedule)
            ->with('success', $order->user->name.match (true) {
                $order->isCancelled() => ' 的款項已標記退還。',
                $paid => ' 已標記收款。',
                default => ' 已改為未收款。',
            });
    }

    /** 管理員取消單筆訂單（不受截止時間限制），全額退款（另外支付的只取消） */
    public function cancelOrder(\App\Models\Order $order)
    {
        $cancelled = $order->cancelAndRefund(auth()->id());

        return redirect()->route('admin.schedules.show', $order->dailySchedule)
            ->with('success', match (true) {
                ! $cancelled => '這筆訂單先前已取消。',
                $order->isPaidSeparately() => "已取消 {$order->user->name} 的訂單。",
                default => "已取消 {$order->user->name} 的訂單並退款 $".number_format($order->total_amount, 0).'。',
            });
    }
}
