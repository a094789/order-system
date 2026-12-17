<x-app-layout title="修改訂單">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 py-4 sm:py-6">
        <a href="{{ route('orders.index') }}" class="inline-flex items-center gap-0.5 -ml-1 text-[17px] text-tint hover:opacity-80">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
            我的訂單
        </a>

        <header class="mt-3 mb-5">
            <h1 class="text-[28px] sm:text-[34px] leading-tight font-bold tracking-tight text-ink">修改訂單</h1>
            <p class="mt-1 text-[15px] text-ink-2 num">{{ $schedule->restaurant->name }}・{{ $schedule->date->format('n/j') }}・{{ $schedule->orderDeadlineDisplay() }} 截止</p>
        </header>

        <div x-data="orderForm(@js($formConfig))">
            <x-order.menu-picker :menu-items="$menuItems" />

            <x-order.checkout :action="route('orders.update', $order)" method="PATCH" submit="確認修改" :note="old('note', (string) $order->note)">
                <x-slot:info>
                    <div class="flex justify-between text-ink-2"><span>原本金額</span><span class="num">${{ number_format($order->total_amount, 0) }}</span></div>
                </x-slot:info>
            </x-order.checkout>
        </div>
    </div>
</x-app-layout>

<x-order.script />
