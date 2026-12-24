<x-app-layout :title="$schedule->restaurant->name">
    @php
        $isOrderable = $schedule->isOrderable();
        $isPassed = $schedule->isDeadlinePassed();
        $menuImages = $schedule->restaurant->menuImages;
    @endphp
    <div class="max-w-[1160px] mx-auto px-4 lg:px-6 py-4 lg:py-6">
        <a href="{{ route(($fromOrders ?? false) ? 'orders.index' : 'menu.index') }}" class="inline-flex items-center gap-1 -ml-1 text-[13px] font-medium text-ink-2 hover:text-ink">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
            {{ ($fromOrders ?? false) ? '我的訂單' : '查看訂餐' }}
        </a>

        {{-- 餐廳 --}}
        <header class="mt-3 mb-4">
            @if($schedule->restaurant->image_path)
                @php($bannerUrl = Storage::url($schedule->restaurant->image_path))
                <button type="button" class="block w-full h-36 sm:h-52 rounded-[12px] overflow-hidden mb-4 cursor-zoom-in bg-fill"
                        onclick="openLightbox('{{ $bannerUrl }}', '{{ addslashes($schedule->restaurant->name) }}')" aria-label="放大餐廳圖片">
                    <img src="{{ $bannerUrl }}" alt="" class="w-full h-full object-cover">
                </button>
            @endif
            <p class="text-[17px] font-semibold text-ink num">{{ $schedule->mealDateDisplay() }}用餐</p>
            <p class="mt-1 text-[14px] num">
                @if($isOrderable)
                    <span x-data="countdown('{{ $schedule->orderDeadlineAt()->toIso8601String() }}', { time: '{{ $schedule->orderDeadlineDisplay() }}' })" :class="urgent ? 'text-warn' : 'text-go'" class="font-medium">
                        <span aria-hidden="true">●</span> <span x-text="text">訂餐中</span>
                    </span>
                @elseif($isPassed)
                    <span class="text-ink-2">訂餐已截止（{{ $schedule->orderDeadlineDisplay() }}），菜單僅供查看。</span>
                @elseif(! $schedule->isRestaurantAvailable())
                    <span class="text-ink-2">這間餐廳已暫停供應，無法訂餐，菜單僅供查看。</span>
                @else
                    <span class="text-ink-2">{{ $schedule->orderStartDisplay() }} 開放訂餐，{{ $schedule->orderDeadlineDisplay() }} 截止。現在可以先看菜單。</span>
                @endif
            </p>
            @if($schedule->pay_separately)
                <p class="mt-2 text-[14px] text-ink-2"><span class="ui-badge is-warn mr-1">另外支付</span>這間不會從錢包扣款，請另外付款。</p>
            @endif
        </header>

        {{-- 菜單照片：橫向捲動的縮圖 --}}
        @if($menuImages->isNotEmpty())
            <div class="mb-5">
                <h2 class="mb-2 text-[13px] font-medium text-ink-2">菜單照片</h2>
                <div class="flex gap-2 overflow-x-auto pb-1 -mx-4 px-4 sm:mx-0 sm:px-0 snap-x">
                    @foreach($menuImages as $img)
                        @php($imgUrl = Storage::url($img->image_path))
                        <button type="button" onclick="openLightbox('{{ $imgUrl }}', '菜單')" aria-label="放大菜單照片 {{ $loop->iteration }}"
                                class="shrink-0 snap-start w-40 sm:w-52 aspect-4/3 rounded-[10px] overflow-hidden bg-fill cursor-zoom-in">
                            <img src="{{ $imgUrl }}" alt="" loading="lazy" class="w-full h-full object-cover hover:scale-[1.02] transition-transform">
                        </button>
                    @endforeach
                </div>
            </div>
        @endif

        <x-order.notices :notices="$notices" />

        {{-- 已經點過但不能自己改（管理員代訂，或已截止） --}}
        @if($order && ! $editing)
            <section class="mb-5">
                <h2 class="ui-section">你的訂單</h2>
                <div class="ui-card">
                    <ul class="ui-row text-[14px] space-y-1">
                        @foreach($order->items as $item)
                            <li class="flex justify-between gap-3">
                                <span class="min-w-0 text-ink"><span class="num text-ink-2">{{ $item->quantity }}×</span> {{ $item->fullName() }}</span>
                                <span class="num text-ink-2 shrink-0">${{ number_format($item->unit_price * $item->quantity, 0) }}</span>
                            </li>
                        @endforeach
                        @if($order->note)
                            <li class="text-[13px] text-ink-2 pt-1">備註：{{ $order->note }}</li>
                        @endif
                    </ul>
                    <p class="ui-row flex justify-between text-[14px] font-semibold text-ink"><span>合計</span><span class="num">${{ number_format($order->total_amount, 0) }}</span></p>
                </div>
                @if($order->proxy_admin_id && $isOrderable)
                    <p class="mt-2 px-4 text-[13px] text-ink-2">這筆由管理員代訂，要修改或取消請聯絡管理員。</p>
                @endif
            </section>
        @endif

        <div x-data="orderForm(@js($formConfig))">
            {{-- 菜單卡片 --}}
            <x-order.menu-picker :menu-items="$menuItems" :orderable="$isOrderable && (! $order || $editing)" />

            @if($editing)
                <x-order.checkout :action="route('orders.update', $order)" :pay-separately="$schedule->pay_separately" method="PATCH" submit="確認修改"
                                  :note="old('note', (string) $order->note)" empty-text="品項都刪掉了。不訂了請按最下面的「取消整筆訂單」。">
                    <x-slot:info>
                        <p class="text-[13px] text-ink-2">改完要按「確認修改」才會生效。原本點的品項維持下單時的價格；新加或改了選項的品項用目前價格。</p>
                        <div class="flex justify-between text-ink-2"><span>原本金額</span><span class="num">${{ number_format($order->total_amount, 0) }}</span></div>
                    </x-slot:info>
                </x-order.checkout>
                <form method="POST" action="{{ route('orders.cancel', $order) }}" class="mt-3"
                      onsubmit="return confirm('確定要取消這筆訂單嗎？{{ $schedule->pay_separately ? '' : '金額會全額退回錢包。' }}')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="ui-btn ui-btn-danger w-full">取消整筆訂單</button>
                </form>
            @elseif($isOrderable && ! $order)
                <x-order.checkout :action="route('orders.store')" :pay-separately="$schedule->pay_separately">
                    <x-slot:hidden><input type="hidden" name="schedule_id" value="{{ $schedule->id }}"></x-slot:hidden>
                </x-order.checkout>
            @endif
        </div>
    </div>
</x-app-layout>

<x-order.script />

