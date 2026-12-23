<x-app-layout title="我的訂單">
    @php
        $hasFilters = !empty($restaurantId) || !empty($dateFrom) || !empty($dateTo);
        $weekDays = ['日', '一', '二', '三', '四', '五', '六'];
    @endphp
    <x-ui.page>
        <x-ui.filter :reset="route('orders.index')" :active="$hasFilters">
            <div>
                <label for="f-restaurant" class="ui-label">餐廳</label>
                <x-ui.select id="f-restaurant" name="restaurant_id">
                    <option value="">全部餐廳</option>
                    @foreach($restaurants as $r)
                        <option value="{{ $r->id }}" @selected($restaurantId == $r->id)>{{ $r->name }}</option>
                    @endforeach
                </x-ui.select>
            </div>
            <div>
                <label for="f-from" class="ui-label">用餐日期（起）</label>
                <input id="f-from" type="date" name="date_from" value="{{ $dateFrom }}" class="ui-input">
            </div>
            <div>
                <label for="f-to" class="ui-label">用餐日期（訖）</label>
                <input id="f-to" type="date" name="date_to" value="{{ $dateTo }}" class="ui-input">
            </div>
            @unless($orders->isEmpty())
                <x-slot:trailing>
                    <x-ui.per-page :per-page="$perPage ?? 10" :all="$perPageAll ?? false" />
                </x-slot:trailing>
            @endunless
        </x-ui.filter>

        @if($orders->isEmpty())
            <x-ui.empty>
                {{ $hasFilters ? '找不到符合篩選條件的訂單。' : '還沒有訂單。' }}
                @unless($hasFilters)
                    <a href="{{ route('menu.index') }}" class="block mt-2 text-tint font-medium">去訂餐</a>
                @endunless
            </x-ui.empty>
        @else
            <div class="space-y-3">
                @foreach($orders as $order)
                    @php
                        $schedule = $order->dailySchedule;
                        $cancelled = $order->isCancelled();
                        $canEdit = !$cancelled && !$order->proxy_admin_id && $schedule->isOrderable();
                    @endphp
                    <article class="ui-card">
                        <div class="ui-row">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <h2 @class(['text-[15px] font-semibold truncate', 'text-ink' => ! $cancelled, 'text-ink-2' => $cancelled])>{{ $schedule->restaurant->name }}</h2>
                                    <p class="text-[13px] text-ink-2 num">
                                        {{ $schedule->date->format('n月j日') }}（{{ $weekDays[$schedule->date->dayOfWeek] }}）
                                    </p>
                                </div>
                                <p @class(['text-[15px] font-semibold num shrink-0', 'text-ink' => ! $cancelled, 'text-ink-3 line-through' => $cancelled])>${{ number_format($order->total_amount, 0) }}</p>
                            </div>
                            @if($order->proxy_admin_id || $cancelled || $canEdit || $schedule->pay_separately)
                                <div class="flex flex-wrap gap-1.5 mt-2">
                                    @if($cancelled)
                                        <span class="ui-badge">{{ $schedule->trashed() ? '整筆訂單取消' : '已取消' }}{{ $schedule->pay_separately ? '' : '・已退款' }}</span>
                                    @elseif($canEdit)
                                        <span class="ui-badge is-go">{{ $schedule->orderDeadlineDisplay() }} 前可修改</span>
                                    @endif
                                    @if($schedule->pay_separately)
                                        <span class="ui-badge {{ $order->isSettled() && ! $cancelled ? 'is-go' : 'is-warn' }}">另外支付{{ $order->isSettled() && ! $cancelled ? '・已收款' : '' }}</span>
                                    @endif
                                    @if($order->proxy_admin_id)
                                        <span class="ui-badge is-warn">管理員代訂</span>
                                    @endif
                                </div>
                            @endif
                        </div>

                        <ul class="ui-row text-[14px] space-y-1">
                            @foreach($order->items as $item)
                                <li class="flex justify-between gap-3">
                                    <span @class(['min-w-0', 'text-ink' => ! $cancelled, 'text-ink-2' => $cancelled])><span class="num text-ink-2">{{ $item->quantity }}×</span> {{ $item->fullName() }}</span>
                                    <span class="num text-ink-2 shrink-0">${{ number_format(bcmul((string)$item->unit_price, (string)$item->quantity, 2), 0) }}</span>
                                </li>
                            @endforeach
                            @if($order->note)
                                <li class="text-[13px] text-ink-2 pt-1">備註：{{ $order->note }}</li>
                            @endif
                        </ul>

                        <div class="ui-row flex items-center justify-between gap-3">
                            <p class="text-[13px] text-ink-3 num">下單於 {{ $order->created_at->format('n/j H:i') }}</p>
                            @if($canEdit)
                                <div class="flex items-center gap-2">
                                    <form method="POST" action="{{ route('orders.cancel', $order) }}" onsubmit="return confirm('確定要取消這筆訂單嗎？{{ $schedule->pay_separately ? '' : '金額會全額退回錢包。' }}')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="ui-btn ui-btn-sm ui-btn-danger">取消訂單</button>
                                    </form>
                                    <a href="{{ route('orders.edit', $order) }}" class="ui-btn ui-btn-sm ui-btn-gray">修改</a>
                                </div>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>

            @if(!($perPageAll ?? false))
                <div class="mt-5">{{ $orders->links() }}</div>
            @endif
        @endif
    </x-ui.page>
</x-app-layout>
