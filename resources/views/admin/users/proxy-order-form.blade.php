<x-app-layout :title="'代訂：' . $user->name">
    <x-ui.page :subtitle="$schedule->restaurant->name" :back="route('admin.users.proxy-order', $user)" back-label="選擇餐廳">
        <p class="-mt-3 mb-5 text-[14px] text-ink-2">
            幫 <span class="text-ink font-semibold">{{ $user->name }}</span> 代訂・{{ $schedule->date->format('n/j') }} 用餐・{{ $schedule->orderDeadlineDisplay() }} 截止
        </p>

        @if($order)
            <p class="mb-5 text-[14px] text-ink-2">{{ $user->name }} 已經點過這間，下面是原本的內容，送出後會直接修改。</p>
        @endif
        <x-order.notices :notices="$notices" />

        <div x-data="orderForm(@js($formConfig))">
            <x-order.menu-picker :menu-items="$menuItems" />

            <x-order.checkout :action="route('admin.users.proxy-order.store', $user)" :pay-separately="$schedule->pay_separately" :note-max="$order && ! $order->proxy_admin_id ? 20 : 500" :submit="$order ? '確認修改' : '確認代訂'" :note="old('note', (string) $order?->note)"
                              :heading="$user->name . ' 的訂單'" :balance="$user->balance" :balance-label="$user->name . ' 的餘額'">
                <x-slot:hidden>
                    <input type="hidden" name="schedule_id" value="{{ $schedule->id }}">
                    @if($order)<input type="hidden" name="order_id" value="{{ $order->id }}">@endif
                </x-slot:hidden>
            </x-order.checkout>
        </div>
    </x-ui.page>
</x-app-layout>

<x-order.script />
