<x-app-layout>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
        <h1 class="text-2xl font-bold text-gray-900 dark:text-white mb-6">後台首頁</h1>

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-4">
                <p class="text-sm text-gray-500 dark:text-gray-400">用戶總數</p>
                <p class="text-3xl font-bold text-gray-900 dark:text-white mt-1">{{ $userCount }}</p>
            </div>
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-4">
                <p class="text-sm text-gray-500 dark:text-gray-400">啟用餐廳</p>
                <p class="text-3xl font-bold text-gray-900 dark:text-white mt-1">{{ $restaurantCount }}</p>
            </div>
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-4">
                <p class="text-sm text-gray-500 dark:text-gray-400">今日訂單</p>
                <p class="text-3xl font-bold text-gray-900 dark:text-white mt-1">{{ $todayOrders }}</p>
            </div>
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-4">
                <p class="text-sm text-gray-500 dark:text-gray-400">今日營業額</p>
                <p class="text-3xl font-bold text-gray-900 dark:text-white mt-1">NT${{ number_format($todayRevenue, 0) }}</p>
            </div>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
            <a href="{{ route('admin.restaurants.index') }}" class="bg-indigo-50 dark:bg-indigo-900/30 hover:bg-indigo-100 dark:hover:bg-indigo-900/50 rounded-xl p-4 text-center transition">
                <svg class="w-8 h-8 mx-auto mb-1 text-indigo-600 dark:text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-2 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                <p class="text-sm font-medium text-indigo-700 dark:text-indigo-300">餐廳管理</p>
            </a>
            <a href="{{ route('admin.schedules.index') }}" class="bg-green-50 dark:bg-green-900/30 hover:bg-green-100 dark:hover:bg-green-900/50 rounded-xl p-4 text-center transition">
                <svg class="w-8 h-8 mx-auto mb-1 text-green-600 dark:text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                <p class="text-sm font-medium text-green-700 dark:text-green-300">每日排程</p>
            </a>
            <a href="{{ route('admin.users.index') }}" class="bg-yellow-50 dark:bg-yellow-900/30 hover:bg-yellow-100 dark:hover:bg-yellow-900/50 rounded-xl p-4 text-center transition">
                <svg class="w-8 h-8 mx-auto mb-1 text-yellow-600 dark:text-yellow-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                <p class="text-sm font-medium text-yellow-700 dark:text-yellow-300">用戶管理</p>
            </a>
            <a href="{{ route('admin.wallet.index') }}" class="bg-purple-50 dark:bg-purple-900/30 hover:bg-purple-100 dark:hover:bg-purple-900/50 rounded-xl p-4 text-center transition">
                <svg class="w-8 h-8 mx-auto mb-1 text-purple-600 dark:text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                <p class="text-sm font-medium text-purple-700 dark:text-purple-300">儲值管理</p>
            </a>
        </div>
    </div>
</x-app-layout>