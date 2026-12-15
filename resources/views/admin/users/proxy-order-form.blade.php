<x-app-layout>
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
        <a href="{{ route('admin.users.proxy-order', $user) }}" class="inline-flex items-center gap-1 text-sm text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200 mb-4">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            選擇餐廳
        </a>

        @if($schedule->restaurant->image_path)
            <div class="relative h-36 rounded-xl overflow-hidden mb-4">
                <img src="{{ Storage::url($schedule->restaurant->image_path) }}" class="w-full h-full object-cover">
                <div class="absolute inset-0 bg-linear-to-t from-black/60 to-transparent"></div>
                <div class="absolute bottom-3 left-4">
                    <h1 class="text-xl font-bold text-white">{{ $schedule->restaurant->name }}</h1>
                </div>
            </div>
        @else
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white mb-2">{{ $schedule->restaurant->name }}</h1>
        @endif

        <p class="text-sm text-gray-500 dark:text-gray-400 mb-2">代訂對象：<strong class="text-gray-900 dark:text-white">{{ $user->name }}</strong>，餘額 NT${{ number_format($user->balance, 0) }}</p>

        <div x-data="orderForm(@js($formConfig))">
            <div class="mb-6">
                <x-order.menu-picker :menu-items="$menuItems" />
            </div>

            <form method="POST" action="{{ route('admin.users.proxy-order.store', $user) }}" @submit="submitting = true" class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-4 space-y-4">
                @csrf
                <input type="hidden" name="schedule_id" value="{{ $schedule->id }}">
                <x-order.hidden-lines />

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">備註</label>
                    <input type="text" name="note" class="w-full border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3 py-2 text-sm">
                </div>

                <div class="flex justify-between text-sm text-gray-600 dark:text-gray-400">
                    <span>{{ $user->name }} 餘額：NT${{ number_format($user->balance, 0) }}</span>
                    <span class="font-bold text-gray-900 dark:text-white">合計：NT$<span x-text="total()"></span></span>
                </div>

                <button type="submit" :disabled="total() === 0 || submitting" class="w-full bg-orange-600 hover:bg-orange-700 disabled:bg-gray-300 dark:disabled:bg-gray-600 text-white font-semibold py-3 rounded-xl transition">
                    確認代訂
                </button>
            </form>
        </div>
    </div>
</x-app-layout>

<x-order.script />
