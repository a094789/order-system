<x-app-layout>
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
        <a href="{{ route('menu.index') }}" class="inline-flex items-center gap-1 text-sm text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200 mb-4">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            今日訂餐
        </a>

        {{-- 餐廳橫幅 --}}
        @if($schedule->restaurant->image_path)
            @php $bannerUrl = Storage::url($schedule->restaurant->image_path); @endphp
            <div class="relative h-44 rounded-xl overflow-hidden mb-4 cursor-zoom-in group"
                 onclick="openLightbox('{{ $bannerUrl }}', '{{ addslashes($schedule->restaurant->name) }}')">
                <img src="{{ $bannerUrl }}" class="w-full h-full object-cover">
                <div class="absolute inset-0 bg-linear-to-t from-black/60 to-transparent"></div>
                <div class="absolute inset-0 flex items-center justify-center opacity-0 group-hover:opacity-100 transition">
                    <span class="bg-black/50 text-white rounded-full p-2">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0zM10 7v3m0 0v3m0-3h3m-3 0H7"/></svg>
                    </span>
                </div>
                <div class="absolute bottom-3 left-4">
                    <h1 class="text-xl font-bold text-white">{{ $schedule->restaurant->name }}</h1>
                    <p class="text-sm text-white/80">{{ $schedule->orderStartDisplay() }} – {{ $schedule->orderDeadlineDisplay() }}</p>
                </div>
            </div>
        @else
            <div class="mb-4">
                <h1 class="text-2xl font-bold text-gray-900 dark:text-white">{{ $schedule->restaurant->name }}</h1>
                <p class="text-sm text-gray-500 dark:text-gray-400">{{ $schedule->orderStartDisplay() }} – {{ $schedule->orderDeadlineDisplay() }}</p>
            </div>
        @endif

        {{-- 菜單圖片（餐廳層級，1-3 張） --}}
        @php $menuImages = $schedule->restaurant->menuImages; @endphp
        @if($menuImages->isNotEmpty())
            <div class="mb-4">
                <p class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide mb-2">菜單</p>
                @php $cols = $menuImages->count() === 1 ? 'grid-cols-1' : ($menuImages->count() === 2 ? 'grid-cols-2' : 'grid-cols-3'); @endphp
                <div class="grid {{ $cols }} gap-2">
                    @foreach($menuImages as $img)
                        @php $imgUrl = Storage::url($img->image_path); @endphp
                        <div class="relative rounded-lg overflow-hidden cursor-zoom-in group aspect-4/3"
                             onclick="openLightbox('{{ $imgUrl }}', '菜單')">
                            <img src="{{ $imgUrl }}" class="w-full h-full object-cover">
                            <div class="absolute inset-0 bg-black/0 group-hover:bg-black/20 transition flex items-center justify-center">
                                <svg class="w-8 h-8 text-white opacity-0 group-hover:opacity-100 transition drop-shadow-sm" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0zM10 7v3m0 0v3m0-3h3m-3 0H7"/></svg>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- 狀態提示 --}}
        @php $isToday = $schedule->date->isToday(); @endphp
        @if(!$isToday && !$schedule->isDeadlinePassed())
            <div class="bg-blue-50 dark:bg-blue-900/30 border border-blue-200 dark:border-blue-700 text-blue-800 dark:text-blue-300 rounded-lg p-3 mb-4 text-sm">
                此排程將於 {{ $schedule->date->format('m/d') }} {{ $schedule->orderStartDisplay() }} 開放訂餐，截止 {{ $schedule->orderDeadlineDisplay() }}。
            </div>
        @elseif($isToday && !$schedule->isStarted())
            <div class="bg-yellow-50 dark:bg-yellow-900/30 border border-yellow-200 dark:border-yellow-700 text-yellow-800 dark:text-yellow-300 rounded-lg p-3 mb-4 text-sm">
                訂餐將於 {{ $schedule->orderStartDisplay() }} 開始，截止 {{ $schedule->orderDeadlineDisplay() }}。
            </div>
        @elseif($schedule->isDeadlinePassed())
            <div class="bg-gray-100 dark:bg-gray-700 border border-gray-300 dark:border-gray-600 text-gray-600 dark:text-gray-400 rounded-lg p-3 mb-4 text-sm">
                訂餐已截止（{{ $schedule->orderDeadlineDisplay() }}）。
            </div>
        @endif

        @php
            $isOrderable = $schedule->isOrderable();
        @endphp

        <div x-data="orderForm(@js($formConfig))">
            {{-- 菜單卡片 --}}
            <x-order.menu-picker :menu-items="$menuItems" :orderable="$isOrderable" />

            @if($isOrderable)
                <form method="POST" action="{{ route('orders.store') }}" @submit="submitting = true" class="mt-6 bg-white dark:bg-gray-800 rounded-xl shadow-sm p-4 space-y-4">
                    @csrf
                    <input type="hidden" name="schedule_id" value="{{ $schedule->id }}">

                    <x-order.hidden-lines />

                    <div x-data="{ noteLeft: 20 }">
                        <div class="flex items-center justify-between mb-1">
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">備註</label>
                            <span class="text-xs tabular-nums" :class="noteLeft <= 5 ? 'text-red-500' : 'text-gray-400 dark:text-gray-500'" x-text="'剩 ' + noteLeft + ' 字'"></span>
                        </div>
                        <input type="text" name="note" placeholder="特殊需求..." maxlength="20"
                               x-on:input="noteLeft = 20 - $el.value.length"
                               class="w-full border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3 py-2 text-sm">
                    </div>

                    <div class="flex items-center justify-between">
                        <div class="text-sm text-gray-600 dark:text-gray-400">
                            錢包餘額：<span class="font-semibold text-gray-900 dark:text-white">NT${{ number_format(auth()->user()->balance, 0) }}</span>
                        </div>
                        <div class="text-right">
                            <div class="text-lg font-bold text-gray-900 dark:text-white">合計：NT$<span x-text="total()"></span></div>
                        </div>
                    </div>

                    <button type="submit" :disabled="total() === 0 || submitting" class="w-full bg-indigo-600 hover:bg-indigo-700 disabled:bg-gray-300 dark:disabled:bg-gray-600 text-white font-semibold py-3 rounded-xl transition">
                        確認訂餐
                    </button>
                </form>
            @endif
        </div>
    </div>
</x-app-layout>

<x-order.script />
