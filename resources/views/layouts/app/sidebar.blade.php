<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-gray-100 antialiased dark:bg-gray-900">
        <flux:sidebar sticky collapsible="mobile" class="border-e border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:sidebar.header>
                <x-app-logo :sidebar="true" href="{{ auth()->user()->homeUrl() }}" />
                <flux:sidebar.collapse class="lg:hidden" />
            </flux:sidebar.header>

            <flux:sidebar.nav>
                <flux:sidebar.group heading="訂餐" class="grid">
                    <flux:sidebar.item icon="shopping-bag" :href="route('menu.index')" :current="request()->routeIs('menu.*')">
                        今日訂餐
                    </flux:sidebar.item>
                    <flux:sidebar.item icon="clipboard-document-list" :href="route('orders.index')" :current="request()->routeIs('orders.*')">
                        我的訂單
                    </flux:sidebar.item>
                    <flux:sidebar.item icon="wallet" :href="route('wallet.index')" :current="request()->routeIs('wallet.*')">
                        我的錢包
                    </flux:sidebar.item>
                </flux:sidebar.group>

                @if (auth()->user()->isAdmin())
                    <flux:sidebar.group heading="餐廳" class="grid">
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
                    </flux:sidebar.group>

                    <flux:sidebar.group heading="用戶" class="grid">
                        <flux:sidebar.item icon="users" :href="route('admin.users.index')" :current="request()->routeIs('admin.users.*')">
                            用戶管理
                        </flux:sidebar.item>
                        <flux:sidebar.item icon="banknotes" :href="route('admin.wallet.index')" :current="request()->routeIs('admin.wallet.*')">
                            儲值管理
                        </flux:sidebar.item>
                        <flux:sidebar.item icon="document-text" :href="route('admin.activity-logs.index')" :current="request()->routeIs('admin.activity-logs.*')">
                            操作紀錄
                        </flux:sidebar.item>
                    </flux:sidebar.group>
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

        <!-- Mobile User Menu -->
        <flux:header class="lg:hidden">
            <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />

            <flux:spacer />

            <flux:dropdown position="top" align="end">
                <flux:profile
                    :initials="auth()->user()->initials()"
                    icon-trailing="chevron-down"
                />

                <flux:menu>
                    <flux:menu.radio.group>
                        <div class="p-0 text-sm font-normal">
                            <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
                                <flux:avatar
                                    :name="auth()->user()->name"
                                    :initials="auth()->user()->initials()"
                                />

                                <div class="grid flex-1 text-start text-sm leading-tight">
                                    <flux:heading class="truncate">{{ auth()->user()->name }}</flux:heading>
                                    <flux:text class="truncate">{{ auth()->user()->email }}</flux:text>
                                </div>
                            </div>
                        </div>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <flux:menu.radio.group>
                        <flux:menu.item :href="route('security.edit')" icon="cog" wire:navigate>
                            {{ __('Settings') }}
                        </flux:menu.item>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <form method="POST" action="{{ route('logout') }}" class="w-full">
                        @csrf
                        <flux:menu.item
                            as="button"
                            type="submit"
                            icon="arrow-right-start-on-rectangle"
                            class="w-full cursor-pointer"
                            data-test="logout-button"
                        >
                            {{ __('Log out') }}
                        </flux:menu.item>
                    </form>
                </flux:menu>
            </flux:dropdown>
        </flux:header>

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
