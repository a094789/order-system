<x-app-layout title="訂單管理">
    @php
        $weekDays = ['日', '一', '二', '三', '四', '五', '六'];
        $hasFilters = !empty($restaurantId) || !empty($dateFrom) || !empty($dateTo) || ($status ?? '') !== '' || $number !== '';
        $sortLink = fn ($key) => request()->fullUrlWithQuery(['sort' => $key, 'dir' => ($sort === $key && $dir === 'desc') ? 'asc' : 'desc', 'page' => 1]);
    @endphp
    <x-ui.page :back="route('admin.dashboard')" back-label="後台">
        <div class="grid lg:grid-cols-[22rem_1fr] gap-6 items-start">
            {{-- 新增排程 --}}
            <section class="lg:sticky lg:top-[82px]">
                <h2 class="ui-section">新增訂單</h2>
                <form method="POST" action="{{ route('admin.schedules.store') }}" class="ui-card-pad space-y-4" x-data="restaurantPicker()">
                    @csrf
                    <div>
                        <label class="ui-label" id="pick-label">餐廳 <span class="text-stop">*</span></label>
                        <div class="relative">
                            <button type="button" @click="open = !open; $nextTick(() => open && $refs.q.focus())" aria-labelledby="pick-label" :aria-expanded="open.toString()"
                                    class="ui-input flex items-center justify-between text-left">
                                <span x-text="selectedName || '請選擇餐廳'" :class="!selectedName && 'text-ink-3'"></span>
                                <svg class="w-4 h-4 text-ink-3" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                            </button>
                            <input type="hidden" name="restaurant_id" :value="selectedId">
                            <div x-show="open" x-cloak x-transition.opacity @click.outside="open = false" @keydown.escape="open = false"
                                 class="absolute z-20 w-full mt-1.5 bg-cell rounded-[10px] ring-1 ring-hairline shadow-[0_12px_32px_rgb(0_0_0/0.2)] overflow-hidden">
                                <div class="p-2 border-b border-hairline">
                                    <input type="search" x-ref="q" x-model="query" placeholder="搜尋餐廳" class="ui-input !py-1.5">
                                </div>
                                <ul class="max-h-60 overflow-y-auto py-1">
                                    <template x-for="r in filtered()" :key="r.id">
                                        <li>
                                            <button type="button" @click="select(r)" class="w-full flex items-center justify-between px-3 py-2 text-[14px] text-ink text-left hover:bg-fill">
                                                <span x-text="r.name"></span>
                                                <svg x-show="r.id === selectedId" class="w-4 h-4 text-tint" fill="none" stroke="currentColor" stroke-width="2.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                            </button>
                                        </li>
                                    </template>
                                    <li x-show="filtered().length === 0" class="px-3 py-2 text-[14px] text-ink-3">沒有符合的餐廳</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                    <div>
                        <label for="sched_date" class="ui-label">用餐日期 <span class="text-stop">*</span></label>
                        {{-- 不能早於開放日期 --}}
                        <x-ui.date-range id="sched_date" single from="date" :start="old('date', today()->toDateString())" x-model="meal" x-effect="min = start || today" />
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="order_start_date" class="ui-label">開放日期</label>
                            <x-ui.date-range id="order_start_date" single clearable from="order_start_date" :start="old('order_start_date', today()->toDateString())" :min="today()->toDateString()" placeholder="用餐當天" x-model="start" />
                        </div>
                        <div>
                            <label for="order_start_time" class="ui-label">開放時間 <span class="text-stop">*</span></label>
                            <input type="time" name="order_start" id="order_start_time" value="{{ old('order_start', now()->format('H:i')) }}" required class="ui-input">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="order_deadline_date" class="ui-label">截止日期</label>
                            <x-ui.date-range id="order_deadline_date" single clearable from="order_deadline_date" :start="old('order_deadline_date', '')" placeholder="用餐當天" x-model="deadline" x-effect="max = meal" />
                        </div>
                        <div>
                            <label for="order_deadline" class="ui-label">截止時間 <span class="text-stop">*</span></label>
                            <input type="time" name="order_deadline" id="order_deadline" value="{{ old('order_deadline', '10:00') }}" required class="ui-input">
                        </div>
                    </div>
                    <p class="ui-hint !mt-0">開放、截止日期留空時，預設為用餐當天。截止日期不能晚於用餐日期。</p>
                    <div class="flex items-center justify-between gap-3 rounded-[10px] bg-canvas px-4 py-2.5">
                        <label for="pay_separately" class="text-[14px] text-ink">
                            另外支付
                            <span class="block text-[12px] text-ink-2">不從用戶錢包扣款，建立後不能更改</span>
                        </label>
                        <input type="checkbox" name="pay_separately" id="pay_separately" value="1" @checked(old('pay_separately')) class="ui-switch">
                    </div>
                    <button type="submit" class="ui-btn ui-btn-primary w-full">建立訂單</button>
                </form>
            </section>

            {{-- 排程列表 --}}
            <section class="min-w-0">
                <x-ui.filter :reset="route('admin.schedules.index')" :active="$hasFilters" :cols="2">
                    <div>
                        <label for="f-restaurant" class="ui-label">餐廳</label>
                        <x-ui.restaurant-select id="f-restaurant" :restaurants="$filterRestaurants" :value="$restaurantId" />
                    </div>
                    <div>
                        <label for="f-id" class="ui-label">訂單編號</label>
                        <input id="f-id" type="search" name="number" value="{{ $number }}" placeholder="例：{{ now()->format('Ymd') }}-01" class="ui-input">
                    </div>
                    <div>
                        <label for="f-status" class="ui-label">狀態</label>
                        <x-ui.select id="f-status" name="status">
                            <option value="" @selected(($status ?? '') === '')>全部</option>
                            <option value="active" @selected(($status ?? '') === 'active')>進行中</option>
                            <option value="passed" @selected(($status ?? '') === 'passed')>已截止</option>
                        </x-ui.select>
                    </div>
                    <div>
                        <label for="f-date" class="ui-label">用餐日期</label>
                        <x-ui.date-range id="f-date" from="date_from" to="date_to" :start="$dateFrom" :end="$dateTo" />
                    </div>
                    <x-slot:trailing>
                        <div class="flex items-center gap-3">
                            <div class="ui-segmented" aria-label="排序">
                                @foreach(['number' => '訂單編號', 'date' => '用餐日', 'start' => '開放時間'] as $key => $label)
                                    <a href="{{ $sortLink($key) }}" @class(['is-on' => $sort === $key])>{{ $label }}@if($sort === $key) {{ $dir === 'asc' ? '↑' : '↓' }}@endif</a>
                                @endforeach
                            </div>
                            @unless($schedules->isEmpty())
                                <span class="hidden sm:inline"><x-ui.per-page :per-page="$perPage ?? 10" :all="$perPageAll ?? false" :options="[10, 20, 50, 100]" /></span>
                            @endunless
                        </div>
                    </x-slot:trailing>
                </x-ui.filter>

                @if($schedules->isEmpty())
                    <x-ui.empty>{{ $hasFilters ? '沒有符合篩選條件的訂單。' : '還沒有訂單，請用「新增訂單」表單建立。' }}</x-ui.empty>
                @else
                    <div class="ui-card">
                        @foreach($schedules as $schedule)
                            @php
                                $passed = $schedule->isDeadlinePassed();
                                $count = $schedule->orders->count();
                            @endphp
                            <div class="ui-row flex items-center gap-3 !pr-2">
                                <a href="{{ route('admin.schedules.show', $schedule) }}" class="flex-1 min-w-0 flex items-center gap-3 group">
                                    <span @class(['w-12 shrink-0 text-center rounded-[8px] py-1', 'bg-fill' => $passed, 'bg-tint-soft' => ! $passed])>
                                        <span @class(['block text-[11px] font-semibold', 'text-ink-2' => $passed, 'text-tint' => ! $passed])>{{ $schedule->date->month }}月・{{ $weekDays[$schedule->date->dayOfWeek] }}</span>
                                        <span @class(['block text-[16px] leading-tight font-semibold num', 'text-ink-2' => $passed, 'text-ink' => ! $passed])>{{ $schedule->date->day }}</span>
                                    </span>
                                    <span class="min-w-0">
                                        <span class="flex items-center gap-2 min-w-0">
                                            <span @class(['text-[15px] truncate group-hover:text-tint', 'text-ink' => ! $passed, 'text-ink-2' => $passed])>{{ $schedule->restaurant->name }}</span>
                                            @if($schedule->pay_separately)<span class="ui-badge is-warn shrink-0">另外支付</span>@endif
                                            @if(! $passed && ! $schedule->isRestaurantAvailable())<span class="ui-badge is-stop shrink-0">餐廳已停用</span>@endif
                                        </span>
                                        <span class="flex flex-wrap gap-x-2 text-[13px] text-ink-2 num"><span>{{ $schedule->number }}</span><span class="text-ink-3">{{ $schedule->orderStartDisplay() }} – {{ $schedule->orderDeadlineDisplay() }}</span></span>
                                    </span>
                                </a>
                                <span @class(['ui-badge num', 'is-tint' => $count > 0])>{{ $count }} 筆</span>
                                @if(! $passed)
                                    <form method="POST" action="{{ route('admin.schedules.destroy', $schedule) }}" onsubmit="return confirm(@js($count > 0 ? '這張訂單有 ' . $count . ' 筆點餐，刪除後將自動' . ($schedule->pay_separately ? '取消' : '退款') . '。確定刪除？' : '確定刪除這張訂單？'))" class="contents">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="ui-icon-btn is-danger" title="刪除訂單" aria-label="刪除 {{ $schedule->restaurant->name }} {{ $schedule->date->format('n/j') }} 的訂單">
                                            <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0"/></svg>
                                        </button>
                                    </form>
                                @else
                                    <span class="w-9 shrink-0" aria-hidden="true"></span>
                                @endif
                            </div>
                        @endforeach
                    </div>
                    @if(!($perPageAll ?? false))
                        <div class="mt-5">{{ $schedules->links() }}</div>
                    @endif
                @endif
            </section>
        </div>
    </x-ui.page>

@if($warn = session('closed_day_warning'))
{{-- 公休日確認 Modal --}}
<div x-data="{ show: true }" x-show="show" role="alertdialog" aria-modal="true" aria-labelledby="closed-title"
     class="fixed inset-0 bg-black/40 z-50 flex items-center justify-center p-6"
     style="display:none">
    {{-- 對話框：標題、說明、兩個按鈕 --}}
    <div class="bg-cell rounded-[12px] shadow-2xl max-w-[18rem] w-full text-center overflow-hidden">
        <div class="px-5 pt-5 pb-4">
            <h3 id="closed-title" class="text-[15px] font-semibold text-ink">店家公休提醒</h3>
            <p class="text-[13px] text-ink mt-1">
                {{ $warn['restaurant_name'] }} 在 {{ $warn['date'] }}（{{ $warn['day_name'] }}）公休。<br>
                仍要安排這天的訂餐嗎？
            </p>
        </div>
        <div class="flex flex-col gap-2 px-4 pb-4">
            <form method="POST" action="{{ route('admin.schedules.store') }}">
                @csrf
                <input type="hidden" name="restaurant_id"       value="{{ old('restaurant_id') }}">
                <input type="hidden" name="date"                value="{{ old('date') }}">
                <input type="hidden" name="order_start"         value="{{ old('order_start') }}">
                <input type="hidden" name="order_start_date"    value="{{ old('order_start_date') }}">
                <input type="hidden" name="order_deadline"      value="{{ old('order_deadline') }}">
                <input type="hidden" name="order_deadline_date" value="{{ old('order_deadline_date') }}">
                <input type="hidden" name="pay_separately"      value="{{ old('pay_separately') ? 1 : 0 }}">
                <input type="hidden" name="force" value="1">
                <button type="submit" class="ui-btn ui-btn-primary w-full">繼續安排</button>
            </form>
            <button type="button" @click="show = false" class="ui-btn ui-btn-gray w-full">重新選擇</button>
        </div>
    </div>
</div>
@endif
</x-app-layout>

<script>
function restaurantPicker() {
    const restaurants = @json($restaurants->map(fn($r) => ['id' => $r->id, 'name' => $r->name, 'closed' => $r->closed_days ?? []])->values());
    return {
        restaurants,
        open: false,
        query: '',
        selectedId: null,
        selectedName: '',
        // 三個日期互相限制：開放 ≤ 用餐、截止 ≤ 用餐；改了其中一個，超出的跟著調整
        today: @js(today()->toDateString()),
        meal: @js(old('date', today()->toDateString())),
        start: @js((string) old('order_start_date', today()->toDateString())),
        deadline: @js((string) old('order_deadline_date', '')),
        init() {
            this.$watch('start', (v) => { if (v && this.meal < v) this.meal = v; this.syncStartTime(); });
            this.$watch('meal', (v) => { if (this.deadline > v) this.deadline = v; this.syncStartTime(); });
            this.syncStartTime();
        },
        // 今天開放時，開放時間不能早於現在（留空＝用餐當天開放）
        syncStartTime() {
            const st = document.getElementById('order_start_time');
            const now = new Date();
            const min = (this.start || this.meal) === this.today ? [now.getHours(), now.getMinutes()].map((n) => String(n).padStart(2, '0')).join(':') : '';
            st.min = min;
            if (min && st.value && st.value < min) st.value = min;
        },
        filtered() { return this.restaurants.filter(r => r.name.toLowerCase().includes(this.query.toLowerCase())); },
        select(r) { this.selectedId = r.id; this.selectedName = r.name; this.open = false; this.query = ''; },
        clear() { this.selectedId = null; this.selectedName = ''; }
    };
}
</script>