<x-app-layout :title="$schedule->restaurant->name . ' ' . $schedule->date->format('n/j')">
    @php
        $itemStats = $schedule->itemSummary()->map(fn ($row) => $row['quantity']);
        $noteOrders = $schedule->orders->filter(fn($o) => !blank($o->note));
        [$statusText, $statusTone] = $schedule->statusBadge();
        $money = fn ($v) => '$'.number_format(abs((float) $v), 0);
    @endphp
    <x-ui.page :back="route('admin.schedules.index')" back-label="訂單管理">
        <x-slot:actions>
            @if($schedule->restaurant->phone)
                <a href="tel:{{ $schedule->restaurant->phone }}" class="ui-btn ui-btn-gray">
                    <svg class="w-4 h-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M2 3.5A1.5 1.5 0 013.5 2h1.148a1.5 1.5 0 011.465 1.175l.513 2.31a1.5 1.5 0 01-1.002 1.738l-1.21.403a11.018 11.018 0 006.06 6.06l.403-1.21a1.5 1.5 0 011.738-1.002l2.31.513A1.5 1.5 0 0118 13.352V14.5a1.5 1.5 0 01-1.5 1.5H15C8.096 16 2.5 10.404 2.5 3.5V3.5z" clip-rule="evenodd"/></svg>
                    <span class="num">{{ $schedule->restaurant->phone }}</span>
                </a>
            @endif
            @if($schedule->orders->isNotEmpty())
                <a href="{{ route('admin.schedules.print', $schedule) }}" target="_blank" class="ui-btn"><x-ui.icon name="print" />列印統計</a>
            @endif
        </x-slot:actions>

        <p class="-mt-3 mb-5 flex flex-wrap items-center gap-2 text-[14px] text-ink-2">
            <span class="num">{{ $schedule->number }}</span>
            <span class="num">{{ $schedule->mealDateDisplay() }}用餐</span>
            <span class="ui-badge {{ $statusTone }}">{{ $statusText }}</span>
            @if($schedule->pay_separately)<span class="ui-badge is-warn">另外支付</span>@endif
        </p>

        {{-- 訂餐時間 --}}
        <section class="ui-card mb-6" x-data="{ editing: {{ $errors->hasAny(['order_start', 'order_deadline', 'order_start_date', 'order_deadline_date']) ? 'true' : 'false' }} }">
            <div class="ui-row flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="text-[13px] text-ink-2">訂餐時間</p>
                    <p class="text-[15px] text-ink num">{{ $schedule->orderStartDisplay() }} – {{ $schedule->orderDeadlineDisplay() }}</p>
                </div>
                <div class="flex gap-2">
                    <button type="button" @click="editing = !editing" :aria-expanded="editing.toString()" class="ui-btn ui-btn-sm ui-btn-gray">調整時間</button>
                    @if($schedule->isOrderable())
                        <form method="POST" action="{{ route('admin.schedules.update', $schedule) }}" onsubmit="return confirm('確定立即截止訂餐？')">
                            @csrf @method('PATCH')
                            <input type="hidden" name="close_now" value="1">
                            <button type="submit" class="ui-btn ui-btn-sm ui-btn-danger">立即截止</button>
                        </form>
                    @endif
                </div>
            </div>

            <form x-show="editing" x-cloak method="POST" action="{{ route('admin.schedules.update', $schedule) }}" class="ui-row grid grid-cols-2 gap-3">
                @csrf @method('PATCH')
                <div>
                    <label for="e-start-date" class="ui-label">開放日期</label>
                    <x-ui.date-range id="e-start-date" single clearable from="order_start_date" :start="old('order_start_date', $schedule->order_start_date?->toDateString())" :max="$schedule->date->toDateString()" placeholder="用餐當天" />
                </div>
                <div>
                    <label for="e-start" class="ui-label">開放時間</label>
                    <input id="e-start" type="time" name="order_start" value="{{ old('order_start', substr($schedule->order_start, 0, 5)) }}" required class="ui-input">
                </div>
                <div>
                    <label for="e-dl-date" class="ui-label">截止日期</label>
                    <x-ui.date-range id="e-dl-date" single clearable from="order_deadline_date" :start="old('order_deadline_date', $schedule->order_deadline_date?->toDateString())" :max="$schedule->date->toDateString()" placeholder="用餐當天" />
                </div>
                <div>
                    <label for="e-dl" class="ui-label">截止時間</label>
                    <input id="e-dl" type="time" name="order_deadline" value="{{ old('order_deadline', substr($schedule->order_deadline, 0, 5)) }}" required class="ui-input">
                </div>
                <div class="col-span-2 flex justify-end gap-2">
                    <button type="button" @click="editing = false" class="ui-btn ui-btn-gray">取消</button>
                    <button type="submit" class="ui-btn ui-btn-primary">儲存</button>
                </div>
            </form>
        </section>

        @if($schedule->pay_separately)
            @php($collected = $schedule->orders->sum('paid_amount'))
            <p class="mb-3 text-[14px] text-ink-2">這張訂單不從用戶錢包扣款，收到錢後在訂單明細打開「已收款」。
                <span class="num">已收 <b class="text-ink">{{ $money($collected) }}</b>・未收 <b class="text-ink">{{ $money($schedule->orders->sum(fn ($o) => max(0, (float) $o->amountDue()))) }}</b></span></p>
        @endif

        {{-- 數字摘要 --}}
        <section class="grid grid-cols-3 gap-3 mb-8">
            @foreach([['訂單', number_format($orderCount).' 筆'], ['人數', number_format($userCount).' 人'], ['總金額', '$'.number_format($totalAmount, 0)]] as [$label, $value])
                <div class="ui-card-pad">
                    <p class="text-[13px] font-medium text-ink-2">{{ $label }}</p>
                    <p class="mt-0.5 text-[18px] sm:text-[24px] leading-tight font-semibold tracking-tight text-ink num">{{ $value }}</p>
                </div>
            @endforeach
        </section>

        <div class="grid lg:grid-cols-2 gap-x-6 items-start">
            {{-- 品項統計：叫餐時照著念 --}}
            <section class="mb-8">
                <h2 class="ui-section">品項統計</h2>
                @if($itemStats->isEmpty())
                    <div class="ui-card ui-row text-[14px] text-ink-2">還沒有人點餐。</div>
                @else
                    <div class="ui-card">
                        @foreach($itemStats as $name => $qty)
                            <div class="ui-row flex justify-between gap-3 text-[14px]">
                                <span class="text-ink">{{ $name }}</span>
                                <span class="text-ink font-semibold num">{{ $qty }}</span>
                            </div>
                        @endforeach
                        <div class="ui-row flex justify-between gap-3 text-[14px]">
                            <span class="text-ink-2">合計</span>
                            <span class="text-ink font-bold num">{{ $itemStats->sum() }}</span>
                        </div>
                    </div>
                @endif

                @if($noteOrders->isNotEmpty())
                    <h3 class="ui-section mt-5">有備註的訂單・{{ $noteOrders->count() }}</h3>
                    <div class="ui-card">
                        @foreach($noteOrders as $o)
                            <div class="ui-row text-[14px]">
                                <p class="text-ink"><span class="font-semibold">{{ $o->user->name }}</span>：{{ $o->note }}</p>
                                <p class="text-[13px] text-ink-2">{{ $o->items->map(fn($i) => $i->quantity.'× '.$i->fullName())->implode('、') }}</p>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>

            {{-- 訂單明細 --}}
            <section class="mb-8">
                <h2 class="ui-section">訂單明細</h2>
                @if($schedule->orders->isEmpty())
                    <div class="ui-card ui-row text-[14px] text-ink-2">目前沒有訂單。</div>
                @else
                    <div class="ui-card">
                        @foreach($schedule->orders as $order)
                            <div class="ui-row">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                            <span class="text-[15px] text-ink font-semibold">{{ $order->user->name }}</span>
                                            @if($order->proxy_admin_id)
                                                <span class="ui-badge is-warn">{{ $order->proxyAdmin->name }} 代訂</span>
                                            @endif
                                        </p>
                                        <ul class="mt-0.5 text-[14px] text-ink-2">
                                            @foreach($order->items as $item)
                                                <li><span class="num">{{ $item->quantity }}×</span> {{ $item->fullName() }}</li>
                                            @endforeach
                                        </ul>
                                        @if($order->note)
                                            <p class="mt-0.5 text-[13px] text-warn">備註：{{ $order->note }}</p>
                                        @endif
                                    </div>
                                    <div class="text-right shrink-0">
                                        <p class="text-[15px] text-ink font-semibold num">${{ number_format($order->total_amount, 0) }}</p>
                                        <p class="text-[13px] text-ink-3 num">{{ $order->created_at->format('H:i') }}</p>
                                    </div>
                                </div>
                                <div class="mt-2 flex flex-wrap items-center justify-end gap-3">
                                @if($schedule->pay_separately)
                                    <form method="POST" action="{{ route('admin.orders.set-paid', $order) }}" class="mr-auto">
                                        @csrf @method('PATCH')
                                        <input type="hidden" name="paid" value="{{ $order->isSettled() ? 0 : 1 }}">
                                        <label class="flex items-center gap-2 text-[14px] text-ink cursor-pointer">
                                            <input type="checkbox" role="switch" class="ui-switch" autocomplete="off" @checked($order->isSettled()) aria-label="{{ $order->user->name }} 已收款" onchange="this.form.submit()">
                                            已收款
                                            @if($order->paid_amount !== null && ! $order->isSettled())
                                                <span class="text-[13px] text-warn num">已收 {{ $money($order->paid_amount) }}，改單後要{{ $order->amountDue() > 0 ? '補收' : '退還' }} {{ $money($order->amountDue()) }}</span>
                                            @endif
                                        </label>
                                    </form>
                                @endif
                                <form method="POST" action="{{ route('admin.orders.cancel', $order) }}"
                                      onsubmit="return confirm('確定取消 {{ addslashes($order->user->name) }} 的訂單？{{ $schedule->pay_separately ? '這筆是另外支付，不會退款到錢包。' : '$'.number_format($order->total_amount, 0).' 會退回該用戶錢包。' }}')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="ui-btn ui-btn-sm ui-btn-danger">{{ $schedule->pay_separately ? '取消訂單' : '取消並退款' }}</button>
                                </form>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

                @if($schedule->refundsDue->isNotEmpty())
                    <h3 class="ui-section mt-5">已取消，要退還現金・{{ $schedule->refundsDue->count() }}</h3>
                    <div class="ui-card">
                        @foreach($schedule->refundsDue as $order)
                            <div class="ui-row flex items-center justify-between gap-3 text-[14px]">
                                <span class="text-ink font-semibold">{{ $order->user->name }} <span class="num font-normal text-ink-2">已收 {{ $money($order->paid_amount) }}</span></span>
                                <form method="POST" action="{{ route('admin.orders.set-paid', $order) }}">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="paid" value="0">
                                    <button type="submit" class="ui-btn ui-btn-sm">已退還</button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>
    </x-ui.page>
</x-app-layout>
