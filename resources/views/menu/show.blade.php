<x-app-layout :title="$schedule->restaurant->name">
    @php
        $isOrderable = $schedule->isOrderable();
        $isPassed = $schedule->isDeadlinePassed();
        $menuImages = $schedule->restaurant->menuImages;
    @endphp
    <div class="max-w-[1160px] mx-auto px-4 lg:px-6 py-4 lg:py-6">
        <a href="{{ route('menu.index') }}" class="inline-flex items-center gap-1 -ml-1 text-[13px] font-medium text-ink-2 hover:text-ink">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
            訂餐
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
            <p class="mt-1 text-[14px] num">
                @if($isOrderable)
                    <span x-data="countdown('{{ $schedule->orderDeadlineAt()->toIso8601String() }}', { time: '{{ $schedule->orderDeadlineAt()->format('H:i') }}' })" :class="urgent ? 'text-warn' : 'text-go'" class="font-medium">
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

        <div x-data="orderForm(@js($formConfig))">
            {{-- 菜單卡片 --}}
            <x-order.menu-picker :menu-items="$menuItems" :orderable="$isOrderable" />

            @if($isOrderable)
                <x-order.checkout :action="route('orders.store')" :pay-separately="$schedule->pay_separately">
                    <x-slot:hidden><input type="hidden" name="schedule_id" value="{{ $schedule->id }}"></x-slot:hidden>
                </x-order.checkout>
            @endif
        </div>
    </div>
</x-app-layout>

<x-order.script />

