<nav class="bg-white dark:bg-gray-800 border-b border-gray-100 dark:border-gray-700">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex">
                <div class="shrink-0 flex items-center">
                    <a href="{{ auth()->user()?->isAdmin() ? route('admin.dashboard') : route('menu.index') }}" class="text-xl font-bold text-gray-900 dark:text-white">
                        {{ config('app.name', '訂餐系統') }}
                    </a>
                </div>

                <div class="hidden space-x-1 sm:-my-px sm:ms-10 sm:flex">
                    @auth
                        @if(auth()->user()->isAdmin())
                            {{-- 訂餐 --}}
                            <a href="{{ route('menu.index') }}"
                               class="inline-flex items-center px-3 pt-1 border-b-2 {{ request()->routeIs('menu*') ? 'border-indigo-500 text-gray-900 dark:text-white' : 'border-transparent text-gray-500 dark:text-gray-300 hover:text-gray-700 dark:hover:text-white hover:border-gray-300' }} text-sm font-medium leading-5 transition">
                                訂餐
                            </a>

                            {{-- 餐廳 dropdown --}}
                            <div class="relative flex items-center" x-data="{ open: false }" @mouseenter="open = true" @mouseleave="open = false">
                                <button @click="open = !open" @keydown.escape="open = false"
                                        class="inline-flex items-center gap-1 px-3 pt-1 h-full border-b-2 {{ request()->routeIs('admin.restaurants*', 'admin.schedules*') ? 'border-indigo-500 text-gray-900 dark:text-white' : 'border-transparent text-gray-500 dark:text-gray-300 hover:text-gray-700 dark:hover:text-white hover:border-gray-300' }} text-sm font-medium leading-5 transition">
                                    餐廳
                                    <svg class="w-3.5 h-3.5 mt-0.5 transition-transform duration-150" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                    </svg>
                                </button>
                                <div x-show="open" @click.outside="open = false"
                                     x-transition:enter="transition ease-out duration-100"
                                     x-transition:enter-start="opacity-0 scale-95"
                                     x-transition:enter-end="opacity-100 scale-100"
                                     x-transition:leave="transition ease-in duration-75"
                                     x-transition:leave-start="opacity-100 scale-100"
                                     x-transition:leave-end="opacity-0 scale-95"
                                     class="absolute top-full left-0 mt-1 w-36 bg-white dark:bg-gray-800 rounded-xl shadow-lg border border-gray-200 dark:border-gray-600 py-1 z-50"
                                     style="display:none">
                                    <a href="{{ route('admin.restaurants.index') }}"
                                       class="block px-4 py-2 text-sm rounded-lg mx-1 {{ request()->routeIs('admin.restaurants*') ? 'text-indigo-600 dark:text-indigo-400 bg-indigo-50 dark:bg-indigo-900/30' : 'text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700' }}">
                                        餐廳管理
                                    </a>
                                    <a href="{{ route('admin.schedules.index') }}"
                                       class="block px-4 py-2 text-sm rounded-lg mx-1 {{ request()->routeIs('admin.schedules*') ? 'text-indigo-600 dark:text-indigo-400 bg-indigo-50 dark:bg-indigo-900/30' : 'text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700' }}">
                                        每日排程
                                    </a>
                                </div>
                            </div>

                            {{-- 用戶 dropdown --}}
                            <div class="relative flex items-center" x-data="{ open: false }" @mouseenter="open = true" @mouseleave="open = false">
                                <button @click="open = !open" @keydown.escape="open = false"
                                        class="inline-flex items-center gap-1 px-3 pt-1 h-full border-b-2 {{ request()->routeIs('admin.users*', 'admin.wallet*', 'admin.activity-logs*') ? 'border-indigo-500 text-gray-900 dark:text-white' : 'border-transparent text-gray-500 dark:text-gray-300 hover:text-gray-700 dark:hover:text-white hover:border-gray-300' }} text-sm font-medium leading-5 transition">
                                    用戶
                                    <svg class="w-3.5 h-3.5 mt-0.5 transition-transform duration-150" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                    </svg>
                                </button>
                                <div x-show="open" @click.outside="open = false"
                                     x-transition:enter="transition ease-out duration-100"
                                     x-transition:enter-start="opacity-0 scale-95"
                                     x-transition:enter-end="opacity-100 scale-100"
                                     x-transition:leave="transition ease-in duration-75"
                                     x-transition:leave-start="opacity-100 scale-100"
                                     x-transition:leave-end="opacity-0 scale-95"
                                     class="absolute top-full left-0 mt-1 w-36 bg-white dark:bg-gray-800 rounded-xl shadow-lg border border-gray-200 dark:border-gray-600 py-1 z-50"
                                     style="display:none">
                                    <a href="{{ route('admin.users.index') }}"
                                       class="block px-4 py-2 text-sm rounded-lg mx-1 {{ request()->routeIs('admin.users*') ? 'text-indigo-600 dark:text-indigo-400 bg-indigo-50 dark:bg-indigo-900/30' : 'text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700' }}">
                                        用戶管理
                                    </a>
                                    <a href="{{ route('admin.wallet.index') }}"
                                       class="block px-4 py-2 text-sm rounded-lg mx-1 {{ request()->routeIs('admin.wallet*') ? 'text-indigo-600 dark:text-indigo-400 bg-indigo-50 dark:bg-indigo-900/30' : 'text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700' }}">
                                        儲值管理
                                    </a>
                                    <a href="{{ route('admin.activity-logs.index') }}"
                                       class="block px-4 py-2 text-sm rounded-lg mx-1 {{ request()->routeIs('admin.activity-logs*') ? 'text-indigo-600 dark:text-indigo-400 bg-indigo-50 dark:bg-indigo-900/30' : 'text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700' }}">
                                        操作紀錄
                                    </a>
                                </div>
                            </div>

                            {{-- 個人 dropdown --}}
                            <div class="relative flex items-center" x-data="{ open: false }" @mouseenter="open = true" @mouseleave="open = false">
                                <button @click="open = !open" @keydown.escape="open = false"
                                        class="inline-flex items-center gap-1 px-3 pt-1 h-full border-b-2 {{ request()->routeIs('orders*', 'wallet*') ? 'border-indigo-500 text-gray-900 dark:text-white' : 'border-transparent text-gray-500 dark:text-gray-300 hover:text-gray-700 dark:hover:text-white hover:border-gray-300' }} text-sm font-medium leading-5 transition">
                                    個人
                                    <svg class="w-3.5 h-3.5 mt-0.5 transition-transform duration-150" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                    </svg>
                                </button>
                                <div x-show="open" @click.outside="open = false"
                                     x-transition:enter="transition ease-out duration-100"
                                     x-transition:enter-start="opacity-0 scale-95"
                                     x-transition:enter-end="opacity-100 scale-100"
                                     x-transition:leave="transition ease-in duration-75"
                                     x-transition:leave-start="opacity-100 scale-100"
                                     x-transition:leave-end="opacity-0 scale-95"
                                     class="absolute top-full left-0 mt-1 w-32 bg-white dark:bg-gray-800 rounded-xl shadow-lg border border-gray-200 dark:border-gray-600 py-1 z-50"
                                     style="display:none">
                                    <a href="{{ route('orders.index') }}"
                                       class="block px-4 py-2 text-sm rounded-lg mx-1 {{ request()->routeIs('orders*') ? 'text-indigo-600 dark:text-indigo-400 bg-indigo-50 dark:bg-indigo-900/30' : 'text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700' }}">
                                        我的訂單
                                    </a>
                                    <a href="{{ route('wallet.index') }}"
                                       class="block px-4 py-2 text-sm rounded-lg mx-1 {{ request()->routeIs('wallet*') ? 'text-indigo-600 dark:text-indigo-400 bg-indigo-50 dark:bg-indigo-900/30' : 'text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700' }}">
                                        我的錢包
                                    </a>
                                </div>
                            </div>

                        @else
                            <a href="{{ route('menu.index') }}"
                               class="inline-flex items-center px-3 pt-1 border-b-2 {{ request()->routeIs('menu*') ? 'border-indigo-500 text-gray-900 dark:text-white' : 'border-transparent text-gray-500 dark:text-gray-300 hover:text-gray-700 dark:hover:text-white hover:border-gray-300' }} text-sm font-medium leading-5 transition">
                                訂餐
                            </a>
                            <a href="{{ route('orders.index') }}"
                               class="inline-flex items-center px-3 pt-1 border-b-2 {{ request()->routeIs('orders*') ? 'border-indigo-500 text-gray-900 dark:text-white' : 'border-transparent text-gray-500 dark:text-gray-300 hover:text-gray-700 dark:hover:text-white hover:border-gray-300' }} text-sm font-medium leading-5 transition">
                                我的訂單
                            </a>
                            <a href="{{ route('wallet.index') }}"
                               class="inline-flex items-center px-3 pt-1 border-b-2 {{ request()->routeIs('wallet*') ? 'border-indigo-500 text-gray-900 dark:text-white' : 'border-transparent text-gray-500 dark:text-gray-300 hover:text-gray-700 dark:hover:text-white hover:border-gray-300' }} text-sm font-medium leading-5 transition">
                                錢包
                            </a>
                        @endif
                    @endauth
                </div>
            </div>

            <div class="hidden sm:flex sm:items-center sm:ms-6 gap-3">
                {{-- 主題切換 --}}
                <div x-data="{ open: false, current: localStorage.getItem('theme') || 'system' }" class="relative">
                    <button @click="open = !open"
                            class="p-1.5 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 text-gray-500 dark:text-gray-400 transition-colors">
                        <svg x-show="current === 'light'" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364-6.364l-.707.707M6.343 17.657l-.707.707M17.657 17.657l-.707-.707M6.343 6.343l-.707-.707M12 8a4 4 0 100 8 4 4 0 000-8z"/></svg>
                        <svg x-show="current === 'dark'" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/></svg>
                        <svg x-show="current === 'system'" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                    </button>
                    <div x-show="open" @click.outside="open = false"
                         class="absolute right-0 mt-1 bg-white dark:bg-gray-800 rounded-xl shadow-lg border border-gray-200 dark:border-gray-600 p-1.5 flex gap-0.5 z-50"
                         style="display:none">
                        <button @click="setTheme('light'); current = 'light'; open = false" title="淺色"
                                :class="current === 'light' ? 'bg-gray-100 dark:bg-gray-700 text-gray-900 dark:text-white' : 'text-gray-500 dark:text-gray-400'"
                                class="p-1.5 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364-6.364l-.707.707M6.343 17.657l-.707.707M17.657 17.657l-.707-.707M6.343 6.343l-.707-.707M12 8a4 4 0 100 8 4 4 0 000-8z"/></svg>
                        </button>
                        <button @click="setTheme('system'); current = 'system'; open = false" title="跟隨系統"
                                :class="current === 'system' ? 'bg-gray-100 dark:bg-gray-700 text-gray-900 dark:text-white' : 'text-gray-500 dark:text-gray-400'"
                                class="p-1.5 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                        </button>
                        <button @click="setTheme('dark'); current = 'dark'; open = false" title="深色"
                                :class="current === 'dark' ? 'bg-gray-100 dark:bg-gray-700 text-gray-900 dark:text-white' : 'text-gray-500 dark:text-gray-400'"
                                class="p-1.5 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/></svg>
                        </button>
                    </div>
                </div>

                @auth
                <div class="relative" x-data="{ open: false }">
                    <button @click="open = !open" class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300 hover:text-gray-900 dark:hover:text-white">
                        <span>{{ auth()->user()->name }}</span>
                        <span class="text-xs text-gray-500 dark:text-gray-400">NT${{ number_format(auth()->user()->balance, 0) }}</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </button>
                    <div x-show="open" @click.outside="open = false" class="absolute right-0 mt-2 w-48 bg-white dark:bg-gray-800 rounded-md shadow-lg border border-gray-200 dark:border-gray-600 z-50">
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="w-full text-left px-4 py-2 text-sm text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700">登出</button>
                        </form>
                    </div>
                </div>
                @endauth
            </div>

            {{-- Mobile hamburger --}}
            <div class="flex items-center sm:hidden">
                <button @click="open = !open" x-data="{ open: false }" class="p-2 rounded-md text-gray-500 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-700">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
            </div>
        </div>
    </div>

    {{-- Mobile menu --}}
    <div class="sm:hidden border-t border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 px-4 py-2 space-y-1" id="mobile-menu" style="display:none">
        @auth
            @if(auth()->user()->isAdmin())
                <a href="{{ route('menu.index') }}" class="block py-2 text-sm {{ request()->routeIs('menu*') ? 'text-indigo-600 dark:text-indigo-400 font-medium' : 'text-gray-700 dark:text-gray-300' }}">訂餐</a>
                <p class="pt-2 pb-0.5 text-xs font-semibold uppercase tracking-wide text-gray-400 dark:text-gray-500">餐廳</p>
                <a href="{{ route('admin.restaurants.index') }}" class="block py-2 pl-3 text-sm {{ request()->routeIs('admin.restaurants*') ? 'text-indigo-600 dark:text-indigo-400 font-medium' : 'text-gray-700 dark:text-gray-300' }}">餐廳管理</a>
                <a href="{{ route('admin.schedules.index') }}" class="block py-2 pl-3 text-sm {{ request()->routeIs('admin.schedules*') ? 'text-indigo-600 dark:text-indigo-400 font-medium' : 'text-gray-700 dark:text-gray-300' }}">每日排程</a>
                <p class="pt-2 pb-0.5 text-xs font-semibold uppercase tracking-wide text-gray-400 dark:text-gray-500">用戶</p>
                <a href="{{ route('admin.users.index') }}" class="block py-2 pl-3 text-sm {{ request()->routeIs('admin.users*') ? 'text-indigo-600 dark:text-indigo-400 font-medium' : 'text-gray-700 dark:text-gray-300' }}">用戶管理</a>
                <a href="{{ route('admin.wallet.index') }}" class="block py-2 pl-3 text-sm {{ request()->routeIs('admin.wallet*') ? 'text-indigo-600 dark:text-indigo-400 font-medium' : 'text-gray-700 dark:text-gray-300' }}">儲值管理</a>
                <a href="{{ route('admin.activity-logs.index') }}" class="block py-2 pl-3 text-sm {{ request()->routeIs('admin.activity-logs*') ? 'text-indigo-600 dark:text-indigo-400 font-medium' : 'text-gray-700 dark:text-gray-300' }}">操作紀錄</a>
                <p class="pt-2 pb-0.5 text-xs font-semibold uppercase tracking-wide text-gray-400 dark:text-gray-500">個人</p>
                <a href="{{ route('orders.index') }}" class="block py-2 pl-3 text-sm {{ request()->routeIs('orders*') ? 'text-indigo-600 dark:text-indigo-400 font-medium' : 'text-gray-700 dark:text-gray-300' }}">我的訂單</a>
                <a href="{{ route('wallet.index') }}" class="block py-2 pl-3 text-sm {{ request()->routeIs('wallet*') ? 'text-indigo-600 dark:text-indigo-400 font-medium' : 'text-gray-700 dark:text-gray-300' }}">我的錢包</a>
            @else
                <a href="{{ route('menu.index') }}" class="block py-2 text-sm {{ request()->routeIs('menu*') ? 'text-indigo-600 dark:text-indigo-400 font-medium' : 'text-gray-700 dark:text-gray-300' }}">訂餐</a>
                <a href="{{ route('orders.index') }}" class="block py-2 text-sm {{ request()->routeIs('orders*') ? 'text-indigo-600 dark:text-indigo-400 font-medium' : 'text-gray-700 dark:text-gray-300' }}">我的訂單</a>
                <a href="{{ route('wallet.index') }}" class="block py-2 text-sm {{ request()->routeIs('wallet*') ? 'text-indigo-600 dark:text-indigo-400 font-medium' : 'text-gray-700 dark:text-gray-300' }}">錢包</a>
            @endif
            <hr class="border-gray-200 dark:border-gray-700">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="block w-full text-left py-2 text-sm text-red-600 dark:text-red-400">登出</button>
            </form>
        @endauth
    </div>
</nav>

<script>
function setTheme(t) {
    if (t === 'dark') {
        document.documentElement.classList.add('dark');
        localStorage.setItem('theme', 'dark');
    } else if (t === 'light') {
        document.documentElement.classList.remove('dark');
        localStorage.setItem('theme', 'light');
    } else {
        localStorage.removeItem('theme');
        if (window.matchMedia('(prefers-color-scheme: dark)').matches) {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }
    }
}
document.addEventListener('DOMContentLoaded', function () {
    const mb = document.getElementById('mobile-menu');
    const btn = document.querySelector('.sm\\:hidden button');
    if (btn && mb) btn.addEventListener('click', () => mb.style.display = mb.style.display === 'none' ? 'block' : 'none');
});
</script>