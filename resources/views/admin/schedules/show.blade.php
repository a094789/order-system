<x-app-layout>
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
        <a href="{{ route('admin.schedules.index') }}" class="inline-flex items-center gap-1 text-sm text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200 mb-4">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            每日排程
        </a>

        {{-- 頁首 --}}
        <div class="flex flex-wrap items-center gap-3 mb-6">
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">{{ $schedule->restaurant->name }}</h1>
            <span class="text-gray-500 dark:text-gray-400">{{ $schedule->date->format('Y/m/d') }}</span>
            @if($schedule->restaurant->phone)
                <a href="tel:{{ $schedule->restaurant->phone }}" class="inline-flex items-center gap-1 text-sm text-gray-500 dark:text-gray-400 hover:text-indigo-600 dark:hover:text-indigo-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                    {{ $schedule->restaurant->phone }}
                </a>
            @endif
            @if($schedule->isOrderable())
                <span class="bg-green-100 dark:bg-green-900 text-green-700 dark:text-green-300 text-xs px-2 py-0.5 rounded-full">訂餐中</span>
            @elseif($schedule->isDeadlinePassed())
                <span class="bg-gray-100 dark:bg-gray-700 text-gray-500 dark:text-gray-400 text-xs px-2 py-0.5 rounded-full">已截止</span>
            @else
                <span class="bg-blue-100 dark:bg-blue-900 text-blue-700 dark:text-blue-300 text-xs px-2 py-0.5 rounded-full">尚未開始</span>
            @endif
        </div>

        {{-- 時間面板 --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-5 mb-6" x-data="{ editing: false }">
            <div class="flex items-center justify-between mb-3">
                <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">訂餐時間</p>
                    <p class="font-semibold text-gray-900 dark:text-white">{{ $schedule->orderStartDisplay() }} – {{ $schedule->orderDeadlineDisplay() }}</p>
                </div>
                <div class="flex gap-2">
                    <button @click="editing = !editing" class="text-sm bg-gray-100 dark:bg-gray-700 hover:bg-gray-200 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-300 px-3 py-1.5 rounded-lg">調整時間</button>
                    @if($schedule->isOrderable())
                        <form method="POST" action="{{ route('admin.schedules.update', $schedule) }}" onsubmit="return confirm('確定立即截止訂餐？')">
                            @csrf @method('PATCH')
                            <input type="hidden" name="close_now" value="1">
                            <button type="submit" class="text-sm bg-red-600 hover:bg-red-700 text-white px-3 py-1.5 rounded-lg">立即截止</button>
                        </form>
                    @endif
                </div>
            </div>

            <div x-show="editing" class="border-t border-gray-200 dark:border-gray-600 pt-4 mt-3">
                <form method="POST" action="{{ route('admin.schedules.update', $schedule) }}" class="grid grid-cols-2 gap-3">
                    @csrf @method('PATCH')
                    <div>
                        <label class="block text-xs text-gray-600 dark:text-gray-400 mb-1">開始日期（選填）</label>
                        <input type="date" name="order_start_date" value="{{ old('order_start_date', $schedule->order_start_date?->format('Y-m-d')) }}" class="w-full border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs text-gray-600 dark:text-gray-400 mb-1">開始時間</label>
                        <input type="time" name="order_start" value="{{ old('order_start', $schedule->order_start) }}" required class="w-full border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs text-gray-600 dark:text-gray-400 mb-1">截止日期（選填）</label>
                        <input type="date" name="order_deadline_date" value="{{ old('order_deadline_date', $schedule->order_deadline_date?->format('Y-m-d')) }}" class="w-full border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs text-gray-600 dark:text-gray-400 mb-1">截止時間</label>
                        <input type="time" name="order_deadline" value="{{ old('order_deadline', $schedule->order_deadline) }}" required class="w-full border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3 py-2 text-sm">
                    </div>
                    <div class="col-span-2 flex gap-2">
                        <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2 rounded-lg text-sm">儲存</button>
                        <button type="button" @click="editing = false" class="bg-gray-100 dark:bg-gray-700 hover:bg-gray-200 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-300 px-4 py-2 rounded-lg text-sm">取消</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- 統計卡片 --}}
        <div class="grid grid-cols-3 gap-4 mb-6">
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-4 text-center">
                <p class="text-xs text-gray-500 dark:text-gray-400">訂單筆數</p>
                <p class="text-3xl font-bold text-gray-900 dark:text-white">{{ $orderCount }}</p>
            </div>
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-4 text-center">
                <p class="text-xs text-gray-500 dark:text-gray-400">訂餐人數</p>
                <p class="text-3xl font-bold text-gray-900 dark:text-white">{{ $userCount }}</p>
            </div>
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-4 text-center">
                <p class="text-xs text-gray-500 dark:text-gray-400">總金額</p>
                <p class="text-2xl font-bold text-gray-900 dark:text-white">NT${{ number_format($totalAmount, 0) }}</p>
            </div>
        </div>

        {{-- 品項統計 --}}
        @php
            $itemStats = $schedule->orders
                ->flatMap(fn($o) => $o->items)
                ->groupBy(fn($i) => $i->fullName())
                ->map(fn($items) => $items->sum('quantity'))
                ->sortByDesc(fn($qty) => $qty);
            $noteOrders = $schedule->orders->filter(fn($o) => !blank($o->note));
        @endphp
        @if($itemStats->isNotEmpty())
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-5 mb-6">
                <h2 class="font-semibold text-gray-900 dark:text-white mb-3">品項統計</h2>
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-gray-100 dark:border-gray-700 text-xs text-gray-400 dark:text-gray-500">
                            <th class="text-left pb-2 font-medium">品項</th>
                            <th class="text-right pb-2 font-medium w-16">數量</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50 dark:divide-gray-700/50">
                        @foreach($itemStats as $name => $qty)
                            <tr>
                                <td class="py-2 text-gray-700 dark:text-gray-300">{{ $name }}</td>
                                <td class="py-2 text-right font-semibold text-gray-900 dark:text-white">{{ $qty }}</td>
                            </tr>
                        @endforeach
                        <tr class="border-t border-gray-200 dark:border-gray-600">
                            <td class="pt-2.5 text-xs text-gray-400 dark:text-gray-500">合計</td>
                            <td class="pt-2.5 text-right font-bold text-gray-900 dark:text-white">{{ $itemStats->sum() }}</td>
                        </tr>
                    </tbody>
                </table>
                @if($noteOrders->isNotEmpty())
                    <div class="mt-4 pt-4 border-t border-gray-100 dark:border-gray-700">
                        <p class="text-xs font-medium text-orange-500 dark:text-orange-400 mb-2">含備註訂單（{{ $noteOrders->count() }} 筆）</p>
                        <div class="space-y-1.5">
                            @foreach($noteOrders as $o)
                                <div class="flex items-start gap-2 text-sm">
                                    <span class="text-gray-700 dark:text-gray-300 shrink-0 font-medium">{{ $o->user->name }}</span>
                                    <span class="text-gray-400 dark:text-gray-500 shrink-0">—</span>
                                    <span class="text-gray-600 dark:text-gray-400">{{ $o->items->map(fn($i) => $i->fullName().' ×'.$i->quantity)->implode('、') }}</span>
                                    <span class="text-orange-500 dark:text-orange-400 shrink-0">｜{{ $o->note }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        @endif

        {{-- 訂單明細 --}}
        <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-3">訂單明細</h2>
        @if($schedule->orders->isEmpty())
            <p class="text-gray-500 dark:text-gray-400">目前無訂單。</p>
        @else
            <div class="space-y-3">
                @foreach($schedule->orders as $order)
                    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-4">
                        <div class="flex justify-between items-start">
                            <div>
                                <span class="font-medium text-gray-900 dark:text-white">{{ $order->user->name }}</span>
                                @if($order->proxy_admin_id)
                                    <span class="ml-2 bg-orange-100 dark:bg-orange-900 text-orange-700 dark:text-orange-300 text-xs px-2 py-0.5 rounded-sm">代訂（{{ $order->proxyAdmin->name }}）</span>
                                @endif
                                <p class="text-xs text-gray-400 dark:text-gray-500 mt-0.5">{{ $order->created_at->format('H:i') }}</p>
                            </div>
                            <div class="flex items-center gap-3">
                                <span class="font-bold text-gray-900 dark:text-white">NT${{ number_format($order->total_amount, 0) }}</span>
                                <form method="POST" action="{{ route('admin.orders.cancel', $order) }}" onsubmit="return confirm('確定取消 {{ $order->user->name }} 的訂單？NT${{ number_format($order->total_amount, 0) }} 會退回該用戶錢包。')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs border border-red-300 dark:border-red-700 text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-900/30 px-2 py-1 rounded-lg">取消並退款</button>
                                </form>
                            </div>
                        </div>
                        <ul class="mt-2 text-sm text-gray-600 dark:text-gray-400 space-y-0.5">
                            @foreach($order->items as $item)
                                <li>{{ $item->fullName() }} × {{ $item->quantity }}</li>
                            @endforeach
                        </ul>
                        @if($order->note)
                            <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">備註：{{ $order->note }}</p>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</x-app-layout>