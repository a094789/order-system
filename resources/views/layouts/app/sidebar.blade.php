<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head')
    </head>
    <body class="has-tabbar min-h-screen bg-canvas text-ink antialiased">
        {{-- collapsible：電腦版可收成只剩圖示（狀態記在瀏覽器）；手機版不顯示側欄，改用底部分頁列 --}}
        <flux:sidebar sticky collapsible class="border-e border-hairline bg-cell">
            <flux:sidebar.header>
                <x-app-logo :sidebar="true" href="{{ auth()->user()->homeUrl() }}" />
                <flux:sidebar.collapse tooltip="收合／展開側欄" class="in-data-flux-sidebar-on-desktop:not-in-data-flux-sidebar-collapsed-desktop:-me-2" />
            </flux:sidebar.header>

            <flux:sidebar.nav>
                <div class="grid">
                    {{-- 不用 flux:sidebar.group 的 heading：Flux 收合時會把整組（連同項目）藏起來；這裡收合時標題改成一條細線 --}}
                    <div class="px-3 py-2 text-sm text-ink-3 font-medium leading-none truncate in-data-flux-sidebar-collapsed-desktop:hidden">訂餐</div>
                    <div class="hidden in-data-flux-sidebar-collapsed-desktop:block mx-2 my-2 border-t border-hairline" aria-hidden="true"></div>
                    <flux:sidebar.item icon="shopping-bag" :href="route('menu.index')" :current="request()->routeIs('menu.*')">
                        今日訂餐
                    </flux:sidebar.item>
                    <flux:sidebar.item icon="clipboard-document-list" :href="route('orders.index')" :current="request()->routeIs('orders.*')">
                        我的訂單
                    </flux:sidebar.item>
                    <flux:sidebar.item icon="wallet" :href="route('wallet.index')" :current="request()->routeIs('wallet.*')">
                        我的錢包
                    </flux:sidebar.item>
                </div>

                @if (auth()->user()->isAdmin())
                    <div class="grid">
                    {{-- 不用 flux:sidebar.group 的 heading：Flux 收合時會把整組（連同項目）藏起來；這裡收合時標題改成一條細線 --}}
                    <div class="px-3 py-2 text-sm text-ink-3 font-medium leading-none truncate in-data-flux-sidebar-collapsed-desktop:hidden">餐廳</div>
                    <div class="hidden in-data-flux-sidebar-collapsed-desktop:block mx-2 my-2 border-t border-hairline" aria-hidden="true"></div>
                        <flux:sidebar.item icon="home" :href="route('admin.dashboard')" :current="request()->routeIs('admin.dashboard')">
                            後台首頁
                        </flux:sidebar.item>
                        <flux:sidebar.item icon="chart-bar" :href="route('admin.stats.index')" :current="request()->routeIs('admin.stats.*')">
                            數據統計
                        </flux:sidebar.item>
                        <flux:sidebar.item icon="building-storefront" :href="route('admin.restaurants.index')" :current="request()->routeIs('admin.restaurants.*', 'admin.menu.*')">
                            餐廳管理
                        </flux:sidebar.item>
                        <flux:sidebar.item icon="calendar-days" :href="route('admin.schedules.index')" :current="request()->routeIs('admin.schedules.*')">
                            每日排程
                        </flux:sidebar.item>
                    </div>

                    <div class="grid">
                    {{-- 不用 flux:sidebar.group 的 heading：Flux 收合時會把整組（連同項目）藏起來；這裡收合時標題改成一條細線 --}}
                    <div class="px-3 py-2 text-sm text-ink-3 font-medium leading-none truncate in-data-flux-sidebar-collapsed-desktop:hidden">用戶</div>
                    <div class="hidden in-data-flux-sidebar-collapsed-desktop:block mx-2 my-2 border-t border-hairline" aria-hidden="true"></div>
                        <flux:sidebar.item icon="users" :href="route('admin.users.index')" :current="request()->routeIs('admin.users.*')">
                            用戶管理
                        </flux:sidebar.item>
                        <flux:sidebar.item icon="banknotes" :href="route('admin.wallet.index')" :current="request()->routeIs('admin.wallet.*')">
                            儲值管理
                        </flux:sidebar.item>
                        <flux:sidebar.item icon="document-text" :href="route('admin.activity-logs.index')" :current="request()->routeIs('admin.activity-logs.*')">
                            操作紀錄
                        </flux:sidebar.item>
                    </div>
                @endif
            </flux:sidebar.nav>

            <flux:spacer />

            <flux:sidebar.nav>
                <flux:sidebar.item icon="moon" x-data x-on:click.prevent="$flux.dark = ! $flux.dark" href="#" class="cursor-pointer">
                    切換深淺色
                </flux:sidebar.item>
            </flux:sidebar.nav>

            <x-desktop-user-menu class="hidden lg:block" :name="auth()->user()->name" />
        </flux:sidebar>

        {{-- 手機：底部分頁列（取代漢堡選單） --}}
        <x-tab-bar />

        {{ $slot }}

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @include('partials.app-extras')

        @fluxScripts
    </body>
</html>
