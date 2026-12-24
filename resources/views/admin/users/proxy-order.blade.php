<x-app-layout :title="'代訂：' . $user->name">
    @php $weekDays = ['日', '一', '二', '三', '四', '五', '六']; @endphp
    <x-ui.page :back="route('admin.users.index')" back-label="用戶管理">
        <div class="ui-card flex items-center gap-3 px-4 py-3 mb-6">
            <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-fill text-[14px] font-semibold text-ink-2">{{ $user->initials() }}</span>
            <div class="flex-1 min-w-0">
                <p class="text-[15px] text-ink truncate">{{ $user->name }}</p>
                <p class="text-[13px] text-ink-2 truncate">{{ $user->email }}</p>
            </div>
            <div class="text-right">
                <p class="text-[13px] text-ink-2">餘額</p>
                <p class="text-[15px] font-semibold text-ink num">${{ number_format($user->balance, 0) }}</p>
            </div>
        </div>

        <h2 class="ui-section">選擇要代訂的餐廳</h2>
        @if($schedules->isEmpty())
            <div class="ui-card ui-row text-[14px] text-ink-2">目前沒有開放訂餐的餐廳。</div>
        @else
            <div class="ui-card">
                @foreach($schedules as $schedule)
                    <a href="{{ route('admin.users.proxy-order.show', [$user, $schedule]) }}" class="ui-row flex items-center gap-3">
                        @if($schedule->restaurant->image_path)
                            <img src="{{ Storage::url($schedule->restaurant->image_path) }}" alt="" class="size-12 shrink-0 rounded-[8px] object-cover">
                        @else
                            <span class="size-12 shrink-0 rounded-[8px] bg-fill flex items-center justify-center text-[15px] font-semibold text-ink-2">{{ mb_substr($schedule->restaurant->name, 0, 1) }}</span>
                        @endif
                        <span class="flex-1 min-w-0">
                            <span class="flex items-center gap-2 text-[15px] text-ink"><span class="truncate">{{ $schedule->restaurant->name }}</span>@if($schedule->pay_separately)<span class="ui-badge is-warn shrink-0">另外支付</span>@endif</span>
                            <span class="block text-[13px] text-ink-2 num">{{ $schedule->date->format('n/j') }}（{{ $weekDays[$schedule->date->dayOfWeek] }}）用餐・<span class="inline-block">{{ $schedule->orderDeadlineDisplay() }} 截止</span></span>
                            @if($ordered->has($schedule->id))
                                <span class="block text-[13px] text-ink-2 truncate"><span class="text-tint font-medium">已點</span>　{{ $ordered[$schedule->id] }}</span>
                            @endif
                        </span>
                        <svg class="w-4 h-4 text-ink-3 shrink-0" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                    </a>
                @endforeach
            </div>
        @endif
    </x-ui.page>
</x-app-layout>
