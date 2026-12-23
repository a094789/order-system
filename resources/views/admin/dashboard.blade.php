<x-app-layout title="後台">
    @php
        // 後台各功能入口：名稱、說明、路由、圖示
        $sections = [
            '餐廳' => [
                ['數據統計', '訂單量、營業額、熱門品項', 'admin.stats.index', 'bars'],
                ['餐廳管理', '餐廳資料、菜單、品項', 'admin.restaurants.index', 'store'],
                ['訂單管理', '安排每天開放訂餐的餐廳', 'admin.schedules.index', 'calendar'],
            ],
            '用戶' => [
                ['用戶管理', '帳號、權限、代訂', 'admin.users.index', 'user'],
                ['儲值管理', '儲值、扣款、調整餘額', 'admin.wallet.index', 'money'],
                ['餘額明細', '每個人儲值、消費與餘額，可列印', 'admin.balances.index', 'wallet'],
                ['登入例外', '審核使用申請，管理其他單位的人', 'admin.sso-exceptions.index', 'shield'],
                ['操作紀錄', '誰在什麼時候改了什麼', 'admin.activity-logs.index', 'log'],
            ],
        ];
    @endphp
    <x-ui.page>
        <section class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-8">
            @foreach([['今日點餐', number_format($todayOrders)], ['今日營業額', '$'.number_format($todayRevenue, 0)], ['啟用餐廳', number_format($restaurantCount)], ['用戶總數', number_format($userCount)]] as [$label, $value])
                <div class="ui-card-pad">
                    <p class="text-[13px] font-medium text-ink-2">{{ $label }}</p>
                    <p class="mt-1 text-[24px] leading-tight font-semibold tracking-tight text-ink num">{{ $value }}</p>
                </div>
            @endforeach
        </section>

        @if($pendingRequests)
            <a href="{{ route('admin.sso-exceptions.index') }}" class="ui-card ui-row !flex items-center justify-between gap-3 mb-8 text-[14px]">
                <span class="text-ink">有 <b class="num">{{ $pendingRequests }}</b> 件使用申請待審核</span>
                <span class="font-medium text-tint shrink-0">前往審核</span>
            </a>
        @endif

        {{-- 今天用餐或正在開放訂餐的訂單 --}}
        <div class="flex items-center justify-between gap-3">
            <h2 class="ui-section">今天的訂單</h2>
            <a href="{{ route('admin.schedules.index') }}" class="mb-2 text-[13px] font-medium text-tint">新增訂單</a>
        </div>
        @if($schedules->isEmpty())
            <div class="ui-card ui-row mb-8 text-[14px] text-ink-2">今天沒有訂單。</div>
        @else
            <div class="ui-card mb-8">
                @foreach($schedules as $schedule)
                    @php([$statusText, $statusTone] = $schedule->statusBadge())
                    <div class="ui-row flex flex-wrap items-center gap-x-4 gap-y-2">
                        <a href="{{ route('admin.schedules.show', $schedule) }}" class="group flex-1 min-w-48">
                            <span class="flex flex-wrap items-center gap-2">
                                <span class="text-[15px] font-medium text-ink group-hover:text-tint">{{ $schedule->restaurant->name }}</span>
                                <span class="ui-badge {{ $statusTone }}">{{ $statusText }}</span>
                                @if($schedule->pay_separately)<span class="ui-badge is-warn">另外支付</span>@endif
                            </span>
                            <span class="mt-0.5 block text-[13px] text-ink-2 num">{{ $schedule->orderDeadlineDisplay() }} 截止@unless($schedule->date->isToday())・<span class="inline-block">{{ $schedule->date->format('n/j') }} 用餐</span>@endunless</span>
                        </a>
                        <span class="text-[14px] text-ink num"><b>{{ $schedule->orders->pluck('user_id')->unique()->count() }}</b> 人・<b>${{ number_format($schedule->orders->sum('total_amount'), 0) }}</b></span>
                        <span class="flex gap-2">
                            <a href="{{ route('admin.schedules.show', $schedule) }}" class="ui-btn ui-btn-sm">查看</a>
                            @if($schedule->orders->isNotEmpty())<a href="{{ route('admin.schedules.print', $schedule) }}" target="_blank" class="ui-btn ui-btn-sm"><x-ui.icon name="print" />列印</a>@endif
                        </span>
                    </div>
                @endforeach
            </div>
        @endif

        {{-- 功能清單：寬螢幕左側選單就有，只在手機顯示 --}}
        <div class="lg:hidden">
        @foreach($sections as $heading => $items)
            <h2 class="ui-section">{{ $heading }}</h2>
            <nav class="ui-card mb-6">
                @foreach($items as [$label, $hint, $route, $icon])
                    <a href="{{ route($route) }}" class="ui-row !flex items-center gap-3">
                        <span class="flex size-8 shrink-0 items-center justify-center rounded-[8px] bg-tint-soft text-tint">
                            <x-ui.icon :name="$icon" />
                        </span>
                        <span class="flex-1 min-w-0">
                            <span class="block text-[14px] font-medium text-ink">{{ $label }}</span>
                            <span class="block text-[13px] text-ink-2 truncate">{{ $hint }}</span>
                        </span>
                        <svg class="w-4 h-4 text-ink-3 shrink-0" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                    </a>
                @endforeach
            </nav>
        @endforeach
        </div>
    </x-ui.page>
</x-app-layout>
