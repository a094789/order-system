<x-app-layout title="我的訂單">
    @php
        $hasFilters = !empty($restaurantId) || !empty($dateFrom) || !empty($dateTo);
    @endphp
    <x-ui.page>
        <x-ui.filter :reset="route('orders.index')" :active="$hasFilters" :cols="2">
            <div>
                <label for="f-restaurant" class="ui-label">餐廳</label>
                <x-ui.restaurant-select id="f-restaurant" :restaurants="$restaurants" :value="$restaurantId" />
            </div>
            <div>
                <label for="f-date" class="ui-label">用餐日期</label>
                <x-ui.date-range id="f-date" from="date_from" to="date_to" :start="$dateFrom" :end="$dateTo" />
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
                    {{-- 平常只顯示摘要，點一下展開明細與修改、取消 --}}
                    <details class="ui-card group">
                        <summary class="ui-row flex items-center gap-3 cursor-pointer list-none [&::-webkit-details-marker]:hidden rounded-[11px] group-open:rounded-b-none hover:bg-fill/50">
                          <div class="flex-1 min-w-0">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <h2 @class(['text-[15px] font-semibold truncate', 'text-ink' => ! $cancelled, 'text-ink-2' => $cancelled])>{{ $schedule->restaurant->name }}</h2>
                                    <p class="text-[13px] text-ink-2 num">
                                        {{ $schedule->mealDateDisplay() }}用餐
                                    </p>
                                    <p class="text-[13px] text-ink-2 truncate group-open:hidden">{{ $order->itemsText() }}</p>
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
                          <svg class="w-4 h-4 text-ink-3 shrink-0 transition-transform group-open:rotate-180" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                        </summary>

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
                    </details>
                @endforeach
            </div>

            @if(!($perPageAll ?? false))
                <div class="mt-5">{{ $orders->links() }}</div>
            @endif
        @endif
    </x-ui.page>
</x-app-layout>
