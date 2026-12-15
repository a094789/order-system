<x-app-layout>
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
        <a href="{{ route('orders.index') }}" class="inline-flex items-center gap-1 text-sm text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200 mb-4">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            我的訂單
        </a>

        <h1 class="text-2xl font-bold text-gray-900 dark:text-white mb-2">修改訂單</h1>
        <p class="text-sm text-gray-500 dark:text-gray-400 mb-6">{{ $schedule->restaurant->name }} — {{ $schedule->date->format('Y/m/d') }}，截止 {{ $schedule->orderDeadlineDisplay() }}</p>

        <div x-data="orderForm(@js($formConfig))">
            <x-order.menu-picker :menu-items="$menuItems" />

            <form method="POST" action="{{ route('orders.update', $order) }}" @submit="submitting = true" class="mt-6 bg-white dark:bg-gray-800 rounded-xl shadow-sm p-4 space-y-4">
                @csrf
                @method('PATCH')

                <x-order.hidden-lines />

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">備註</label>
                    <input type="text" name="note" value="{{ old('note', $order->note) }}" class="w-full border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3 py-2 text-sm">
                </div>

                <div class="flex items-center justify-between text-sm text-gray-600 dark:text-gray-400">
                    <span>原始金額：NT${{ number_format($order->total_amount, 0) }}</span>
                    <span>錢包餘額：NT${{ number_format(auth()->user()->balance, 0) }}</span>
                </div>
                <div class="text-right text-lg font-bold text-gray-900 dark:text-white">新合計：NT$<span x-text="total()"></span></div>

                <button type="submit" :disabled="total() === 0 || submitting" class="w-full bg-indigo-600 hover:bg-indigo-700 disabled:bg-gray-300 dark:disabled:bg-gray-600 text-white font-semibold py-3 rounded-xl transition">
                    確認修改
                </button>
            </form>
        </div>
    </div>
</x-app-layout>

<x-order.script />
