<x-app-layout :title="'代訂：' . $user->name">
    <x-ui.page :subtitle="$schedule->restaurant->name" :back="route('admin.users.proxy-order', $user)" back-label="選擇餐廳">
        <p class="-mt-3 mb-5 text-[14px] text-ink-2">
            幫 <span class="text-ink font-semibold">{{ $user->name }}</span> 代訂・{{ $schedule->date->format('n/j') }} 用餐・{{ $schedule->orderDeadlineDisplay() }} 截止
        </p>

        <div x-data="orderForm(@js($formConfig))">
            <x-order.menu-picker :menu-items="$menuItems" />

            <x-order.checkout :action="route('admin.users.proxy-order.store', $user)" :pay-separately="$schedule->pay_separately" :note-max="500" submit="確認代訂"
                              :heading="$user->name . ' 的訂單'" :balance="$user->balance" :balance-label="$user->name . ' 的餘額'">
                <x-slot:hidden>
                    <input type="hidden" name="schedule_id" value="{{ $schedule->id }}">
                </x-slot:hidden>
            </x-order.checkout>
        </div>
    </x-ui.page>
</x-app-layout>

<x-order.script />
