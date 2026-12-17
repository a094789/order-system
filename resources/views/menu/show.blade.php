<x-app-layout :title="$schedule->restaurant->name">
    @php
        $isOrderable = $schedule->isOrderable();
        $isPassed = $schedule->isDeadlinePassed();
        $menuImages = $schedule->restaurant->menuImages;
    @endphp
    <div class="max-w-5xl mx-auto px-4 sm:px-6 py-4 sm:py-6">
        <a href="{{ route('menu.index') }}" class="inline-flex items-center gap-0.5 -ml-1 text-[17px] text-tint hover:opacity-80">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
            訂餐
        </a>

        {{-- 餐廳 --}}
        <header class="mt-3 mb-5">
            @if($schedule->restaurant->image_path)
                @php($bannerUrl = Storage::url($schedule->restaurant->image_path))
                <button type="button" class="block w-full h-36 sm:h-52 rounded-[18px] overflow-hidden mb-4 cursor-zoom-in bg-fill"
                        onclick="openLightbox('{{ $bannerUrl }}', '{{ addslashes($schedule->restaurant->name) }}')" aria-label="放大餐廳圖片">
                    <img src="{{ $bannerUrl }}" alt="" class="w-full h-full object-cover">
                </button>
            @endif
            <h1 class="text-[28px] sm:text-[34px] leading-tight font-bold tracking-tight text-ink">{{ $schedule->restaurant->name }}</h1>
            <p class="mt-1 text-[15px] num">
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
        </header>

        {{-- 菜單照片：橫向捲動的縮圖 --}}
        @if($menuImages->isNotEmpty())
            <div class="mb-5">
                <h2 class="px-4 mb-1.5 text-[13px] text-ink-2">菜單照片</h2>
                <div class="flex gap-2 overflow-x-auto pb-1 -mx-4 px-4 sm:mx-0 sm:px-0 snap-x">
                    @foreach($menuImages as $img)
                        @php($imgUrl = Storage::url($img->image_path))
                        <button type="button" onclick="openLightbox('{{ $imgUrl }}', '菜單')" aria-label="放大菜單照片 {{ $loop->iteration }}"
                                class="shrink-0 snap-start w-40 sm:w-52 aspect-4/3 rounded-[12px] overflow-hidden bg-fill cursor-zoom-in">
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
                <x-order.checkout :action="route('orders.store')">
                    <x-slot:hidden><input type="hidden" name="schedule_id" value="{{ $schedule->id }}"></x-slot:hidden>
                </x-order.checkout>
            @endif
        </div>
    </div>
</x-app-layout>

<x-order.script />

