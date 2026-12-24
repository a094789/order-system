@php
    // 版面與短網址系統相同：左側選單、58px 頂列（收合按鈕＋頁面標題）、內容
    $nav = [
        '訂餐' => [
            ['查看訂餐', 'bag', 'menu.index', ['menu.*']],
            ['我的訂單', 'orders', 'orders.index', ['orders.*']],
            ['我的錢包', 'wallet', 'wallet.index', ['wallet.*']],
        ],
    ];
    $badges = [];
    if (auth()->user()->isAdmin()) {
        $badges['admin.sso-exceptions.index'] = App\Models\SsoRequest::pendingCount();
        $nav['餐廳'] = [
            ['後台首頁', 'home', 'admin.dashboard', ['admin.dashboard']],
            ['數據統計', 'bars', 'admin.stats.index', ['admin.stats.*']],
            ['餐廳管理', 'store', 'admin.restaurants.index', ['admin.restaurants.*', 'admin.menu.*']],
            ['訂單管理', 'calendar', 'admin.schedules.index', ['admin.schedules.*']],
        ];
        $nav['用戶'] = [
            ['用戶管理', 'user', 'admin.users.index', ['admin.users.*']],
            ['儲值管理', 'money', 'admin.wallet.index', ['admin.wallet.*']],
            ['餘額明細', 'wallet', 'admin.balances.index', ['admin.balances.*']],
            ['登入例外', 'shield', 'admin.sso-exceptions.index', ['admin.sso-exceptions.*']],
            ['操作紀錄', 'log', 'admin.activity-logs.index', ['admin.activity-logs.*']],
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
                                <x-ui.icon :name="$icon" /><span class="ui-text">{{ $label }}</span>
                                @if ($count = $badges[$to] ?? 0)<span class="ui-badge is-warn ui-text ml-auto num" aria-label="{{ $count }} 件待審核">{{ $count }}</span>@endif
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
                        <x-ui.icon name="sidebar" />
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
