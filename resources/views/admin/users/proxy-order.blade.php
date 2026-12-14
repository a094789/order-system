<x-app-layout>
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
        <a href="{{ route('admin.users.index') }}" class="inline-flex items-center gap-1 text-sm text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200 mb-4">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            用戶管理
        </a>

        <h1 class="text-2xl font-bold text-gray-900 dark:text-white mb-1">代訂餐</h1>
        <p class="text-sm text-gray-500 dark:text-gray-400 mb-6">為 {{ $user->name }}（{{ $user->email }}）代為訂餐，餘額 NT${{ number_format($user->balance, 0) }}</p>

        @if($schedules->isEmpty())
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-8 text-center text-gray-500 dark:text-gray-400">
                目前沒有可訂餐的排程。
            </div>
        @else
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach($schedules as $schedule)
                    <a href="{{ route('admin.users.proxy-order.show', [$user, $schedule]) }}" class="bg-white dark:bg-gray-800 rounded-xl shadow-sm overflow-hidden hover:shadow-lg transition block">
                        @if($schedule->restaurant->image_path)
                            <div class="h-28 overflow-hidden relative">
                                <img src="{{ Storage::url($schedule->restaurant->image_path) }}" class="w-full h-full object-cover">
                                <div class="absolute inset-0 bg-linear-to-t from-black/50 to-transparent"></div>
                            </div>
                        @else
                            <div class="h-28 bg-linear-to-br from-gray-100 to-gray-200 dark:from-gray-700 dark:to-gray-600 flex items-center justify-center">
                                <svg class="w-10 h-10 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                            </div>
                        @endif
                        <div class="p-3">
                            <h3 class="font-semibold text-gray-900 dark:text-white">{{ $schedule->restaurant->name }}</h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">{{ $schedule->date->format('m/d') }} {{ $schedule->orderStartDisplay() }} – {{ $schedule->orderDeadlineDisplay() }}</p>
                        </div>
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</x-app-layout>