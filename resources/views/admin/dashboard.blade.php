<x-app-layout title="後台">
    @php
        // 後台各功能入口：名稱、說明、路由、圖示、圖示底色（同 iOS 設定的彩色圖示方塊）
        $sections = [
            '餐廳' => [
                ['數據統計', '訂單量、營業額、熱門品項', 'admin.stats.index', 'chart-bar', 'bg-[#5856d6]'],
                ['餐廳管理', '餐廳資料、菜單、品項', 'admin.restaurants.index', 'building-storefront', 'bg-[#ff9500]'],
                ['每日排程', '安排每天開放訂餐的餐廳', 'admin.schedules.index', 'calendar-days', 'bg-[#ff3b30]'],
            ],
            '用戶' => [
                ['用戶管理', '帳號、權限、代訂', 'admin.users.index', 'users', 'bg-[#34c759]'],
                ['儲值管理', '儲值、扣款、調整餘額', 'admin.wallet.index', 'banknotes', 'bg-[#007aff]'],
                ['操作紀錄', '誰在什麼時候改了什麼', 'admin.activity-logs.index', 'document-text', 'bg-[#8e8e93]'],
            ],
        ];
    @endphp
    <x-ui.page title="後台">
        <section class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-8">
            @foreach([['今日訂單', number_format($todayOrders)], ['今日營業額', '$'.number_format($todayRevenue, 0)], ['啟用餐廳', number_format($restaurantCount)], ['用戶總數', number_format($userCount)]] as [$label, $value])
                <div class="ui-card-pad">
                    <p class="text-[13px] font-medium text-ink-2">{{ $label }}</p>
                    <p class="mt-1 text-[28px] leading-tight font-bold tracking-tight text-ink num">{{ $value }}</p>
                </div>
            @endforeach
        </section>

        @foreach($sections as $heading => $items)
            <h2 class="ui-section">{{ $heading }}</h2>
            <nav class="ui-card mb-6">
                @foreach($items as [$label, $hint, $route, $icon, $bg])
                    <a href="{{ route($route) }}" class="ui-row flex items-center gap-3 !pl-3">
                        <span class="flex size-8 shrink-0 items-center justify-center rounded-[8px] text-white {{ $bg }}">
                            <flux:icon :name="$icon" variant="solid" class="size-5" />
                        </span>
                        <span class="flex-1 min-w-0">
                            <span class="block text-[17px] text-ink">{{ $label }}</span>
                            <span class="block text-[13px] text-ink-2 truncate">{{ $hint }}</span>
                        </span>
                        <svg class="w-4 h-4 text-ink-3 shrink-0" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                    </a>
                @endforeach
            </nav>
        @endforeach
    </x-ui.page>
</x-app-layout>
