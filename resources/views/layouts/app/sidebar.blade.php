@php
    // 版面與短網址系統相同：左側選單、58px 頂列（收合按鈕＋頁面標題）、內容
    $nav = [
        '訂餐' => [
            ['今日訂餐', 'shopping-bag', 'menu.index', ['menu.*']],
            ['我的訂單', 'clipboard-document-list', 'orders.index', ['orders.*']],
            ['我的錢包', 'wallet', 'wallet.index', ['wallet.*']],
        ],
    ];
    if (auth()->user()->isAdmin()) {
        $nav['餐廳'] = [
            ['後台首頁', 'home', 'admin.dashboard', ['admin.dashboard']],
            ['數據統計', 'chart-bar', 'admin.stats.index', ['admin.stats.*']],
            ['餐廳管理', 'building-storefront', 'admin.restaurants.index', ['admin.restaurants.*', 'admin.menu.*']],
            ['每日排程', 'calendar-days', 'admin.schedules.index', ['admin.schedules.*']],
        ];
        $nav['用戶'] = [
            ['用戶管理', 'users', 'admin.users.index', ['admin.users.*']],
            ['儲值管理', 'banknotes', 'admin.wallet.index', ['admin.wallet.*']],
            ['操作紀錄', 'document-text', 'admin.activity-logs.index', ['admin.activity-logs.*']],
        ];
    }
    $heading = request()->routeIs('security.*', 'appearance.*') ? __('Settings') : ($title ?? '');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head')
    </head>
    <body class="has-tabbar bg-canvas text-ink antialiased">
        <div class="ui-app">
            <aside class="ui-side" id="ui-side">
                <a href="{{ auth()->user()->homeUrl() }}" class="ui-brand">
                    <span class="ui-logo"><x-app-logo-icon class="fill-current" /></span>
                    <span class="ui-text">{{ config('app.name', '訂餐系統') }}</span>
                </a>

                <nav aria-label="主選單">
                    @foreach ($nav as $group => $items)
                        <div @class(['ui-group', '!mt-0' => $loop->first])>{{ $group }}</div>
                        @foreach ($items as [$label, $icon, $to, $active])
                            <a href="{{ route($to) }}" data-label="{{ $label }}" @class(['ui-nav', 'is-active' => request()->routeIs(...$active)]) @if (request()->routeIs($to)) aria-current="page" @endif>
                                <flux:icon :name="$icon" variant="outline" /><span class="ui-text">{{ $label }}</span>
                            </a>
                        @endforeach
                    @endforeach
                </nav>

                <x-desktop-user-menu />
            </aside>

            <div class="ui-main">
                <header class="ui-head">
                    <button type="button" class="ui-icon-btn -ml-2 hidden! lg:inline-grid!" aria-controls="ui-side" title="收合／展開側欄" aria-label="收合或展開側欄"
                            x-data="{ collapsed: document.documentElement.classList.contains('nav-collapsed') }" :aria-expanded="(! collapsed).toString()"
                            @click="collapsed = document.documentElement.classList.toggle('nav-collapsed'); localStorage.setItem('nav-collapsed', collapsed ? '1' : '0')">
                        <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2.5"/><path d="M9 4v16"/></svg>
                    </button>
                    <h1>{{ $heading }}</h1>
                </header>

                <main>
                    {{ $slot }}
                </main>
            </div>
        </div>

        {{-- 手機：底部分頁列（取代漢堡選單） --}}
        <x-tab-bar />

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @include('partials.app-extras')

        @fluxScripts
    </body>
</html>
