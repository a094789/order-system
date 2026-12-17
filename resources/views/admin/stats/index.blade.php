<x-app-layout title="數據統計">
    @php
        $section = 'ui-card-pad';
        $h2 = 'text-[17px] font-semibold text-ink';
        $hint = 'text-[13px] text-ink-2';
        $money = fn ($v) => '$'.number_format($v, 0);
        $tiles = [
            ['key' => 'orders', 'label' => '訂單數', 'fmt' => fn ($v) => number_format($v)],
            ['key' => 'revenue', 'label' => '營業額', 'fmt' => $money],
            ['key' => 'users', 'label' => '訂餐人數', 'fmt' => fn ($v) => number_format($v)],
            ['key' => 'average', 'label' => '平均每筆', 'fmt' => $money],
        ];
        $dailyData = $daily->map(fn ($d) => ['label' => $d['label'], 'orders' => $d['orders'], 'revenue' => $d['revenue']])->values();
    @endphp

    <x-ui.page title="數據統計" :back="route('admin.dashboard')" back-label="後台" width="full"
               :subtitle="\Illuminate\Support\Carbon::parse($filters['from'])->format('Y/n/j') . ' – ' . \Illuminate\Support\Carbon::parse($filters['to'])->format('Y/n/j') . '・依用餐日計算，不含已取消的訂單'">
      <div class="space-y-6">

        {{-- 篩選：一列 --}}
        <form method="GET" action="{{ route('admin.stats.index') }}" x-data="{ preset: @js($filters['preset']) }"
              class="{{ $section }} flex flex-wrap items-end gap-3">
            <label class="text-sm">
                <span class="ui-label">期間</span>
                <x-ui.select name="preset" x-model="preset" class="min-w-40">
                    @foreach($presets as $value => $label)
                        <option value="{{ $value }}" @selected($filters['preset'] === $value)>{{ $label }}</option>
                    @endforeach
                </x-ui.select>
            </label>
            <label class="text-sm" x-show="preset === 'custom'" x-cloak>
                <span class="ui-label">從</span>
                <input type="date" name="from" value="{{ $filters['from'] }}" class="ui-input w-auto">
            </label>
            <label class="text-sm" x-show="preset === 'custom'" x-cloak>
                <span class="ui-label">到</span>
                <input type="date" name="to" value="{{ $filters['to'] }}" class="ui-input w-auto">
            </label>
            <label class="text-sm">
                <span class="ui-label">餐廳</span>
                <x-ui.select name="restaurant_id" class="min-w-40">
                    <option value="">全部餐廳</option>
                    @foreach($restaurants as $r)
                        <option value="{{ $r->id }}" @selected($filters['restaurant_id'] === $r->id)>{{ $r->name }}{{ $r->trashed() ? '（已刪除）' : '' }}</option>
                    @endforeach
                </x-ui.select>
            </label>
            <button type="submit" class="ui-btn ui-btn-primary">套用</button>
            <a href="{{ route('admin.stats.export', request()->only('preset', 'from', 'to', 'restaurant_id')) }}"
               class="ui-btn ui-btn-gray sm:ml-auto">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0l-4-4m4 4l4-4M4 17v2a2 2 0 002 2h12a2 2 0 002-2v-2"/></svg>
                匯出 CSV
            </a>
        </form>

        {{-- 總覽 --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
            @foreach($tiles as $tile)
                @php($change = $summary['change'][$tile['key']])
                <div class="{{ $section }}">
                    <p class="text-[13px] font-medium text-ink-2">{{ $tile['label'] }}</p>
                    <p class="text-[28px] leading-tight font-bold tracking-tight text-ink mt-0.5 num">{{ ($tile['fmt'])($summary['now'][$tile['key']]) }}</p>
                    <p class="text-[13px] mt-1 {{ $change === null ? 'text-ink-3' : ($change >= 0 ? 'text-go' : 'text-stop') }}"
                       title="與前一段期間 {{ $summary['previousLabel'] }} 比較">
                        @if($change === null)
                            前期（{{ $summary['previousLabel'] }}）無資料
                        @else
                            {{ $change >= 0 ? '▲' : '▼' }} {{ number_format(abs($change), 1) }}%
                            <span class="text-ink-3">vs {{ $summary['previousLabel'] }}</span>
                        @endif
                    </p>
                </div>
            @endforeach
        </div>
        @if($summary['cancelled'])
            <p class="{{ $hint }} -mt-3 px-1">另有 {{ $summary['cancelled'] }} 筆已取消（已退款）的訂單未列入統計。</p>
        @endif

        {{-- 每日趨勢：一次只看一個指標，避免雙 Y 軸 --}}
        <section class="{{ $section }}" x-data="{ metric: 'revenue', hover: null, data: @js($dailyData),
                get max() { return Math.max(1, ...this.data.map(d => d[this.metric])); },
                fmt(v) { return this.metric === 'revenue' ? '$' + Math.round(v).toLocaleString() : v + ' 筆'; } }">
            <div class="flex flex-wrap items-baseline justify-between gap-3 mb-4">
                <h2 class="{{ $h2 }}">每日趨勢</h2>
                <div class="ui-segmented" role="group" aria-label="指標">
                    <button type="button" @click="metric = 'revenue'" :class="metric === 'revenue' && 'is-on'" :aria-pressed="(metric === 'revenue').toString()">營業額</button>
                    <button type="button" @click="metric = 'orders'" :class="metric === 'orders' && 'is-on'" :aria-pressed="(metric === 'orders').toString()">訂單數</button>
                </div>
            </div>

            <div class="relative">
                <div class="absolute right-0 -top-1 {{ $hint }}" x-text="'最高 ' + fmt(max)"></div>
                <div class="flex items-end gap-[2px] h-48 pt-5 border-b border-hairline" @mouseleave="hover = null">
                    <template x-for="(d, i) in data" :key="i">
                        <div class="flex-1 h-full flex items-end cursor-default" @mouseenter="hover = i" @focus="hover = i" tabindex="0"
                             :aria-label="d.label + '：' + fmt(d[metric])">
                            <div class="w-full rounded-t-[4px] transition-colors"
                                 :class="hover === i ? 'bg-tint' : 'bg-tint/70'"
                                 :style="{ height: (d[metric] / max * 100) + '%', minHeight: d[metric] > 0 ? '2px' : '0' }"></div>
                        </div>
                    </template>
                </div>
                <div class="flex justify-between mt-1 {{ $hint }}">
                    <span x-text="data[0]?.label"></span>
                    <span x-text="data[data.length - 1]?.label"></span>
                </div>
                <div x-show="hover !== null" x-cloak :style="hover !== null && { left: Math.min(90, Math.max(10, (hover + 0.5) / data.length * 100)) + '%' }"
                     class="absolute -top-2 -translate-x-1/2 bg-cell ring-1 ring-hairline text-ink text-[13px] rounded-[10px] px-3 py-2 shadow-[0_8px_30px_rgb(0_0_0/0.15)] pointer-events-none whitespace-nowrap num">
                    <template x-if="hover !== null">
                        <div>
                            <div class="font-medium" x-text="data[hover].label"></div>
                            <div x-text="'營業額 $' + Math.round(data[hover].revenue).toLocaleString() + '・' + data[hover].orders + ' 筆'"></div>
                        </div>
                    </template>
                </div>
            </div>

            <details class="mt-4 text-sm">
                <summary class="cursor-pointer text-tint hover:opacity-70">以表格檢視</summary>
                <div class="mt-2 max-h-72 overflow-y-auto">
                    <table class="w-full">
                        <thead class="text-xs text-ink-3 sticky top-0 bg-cell">
                            <tr><th class="text-left py-1 font-medium">日期</th><th class="text-right py-1 font-medium">訂單</th><th class="text-right py-1 font-medium">營業額</th></tr>
                        </thead>
                        <tbody class="divide-y divide-hairline text-ink tabular-nums">
                            @foreach($daily as $d)
                                <tr><td class="py-1">{{ $d['label'] }}</td><td class="py-1 text-right">{{ $d['orders'] }}</td><td class="py-1 text-right">{{ $money($d['revenue']) }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </details>
        </section>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <section class="{{ $section }}">
                <div class="flex items-baseline justify-between mb-4"><h2 class="{{ $h2 }}">餐廳排行</h2><span class="{{ $hint }}">依營業額</span></div>
                @include('admin.stats.partials.hbars', ['rows' => $byRestaurant->map(fn ($r) => [
                    'label' => $r['name'], 'value' => $r['revenue'], 'text' => $money($r['revenue']),
                    'sub' => $r['orders'].' 筆・'.number_format($r['share'], 0).'%',
                ])])
            </section>

            <section class="{{ $section }}">
                <div class="flex items-baseline justify-between mb-4"><h2 class="{{ $h2 }}">熱門品項 Top 10</h2><span class="{{ $hint }}">依數量</span></div>
                @include('admin.stats.partials.hbars', ['rows' => $topItems->map(fn ($i) => [
                    'label' => $i['name'], 'value' => $i['quantity'], 'text' => $i['quantity'].' 份', 'sub' => $money($i['revenue']),
                ])])
            </section>
        </div>

        {{-- 飲料偏好 --}}
        <section class="{{ $section }}">
            <div class="flex items-baseline justify-between mb-4">
                <h2 class="{{ $h2 }}">飲料偏好</h2>
                <span class="{{ $hint }}">共 {{ number_format($drinks['cups']) }} 杯・店家固定的甜度冰塊不列入</span>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-6">
                @foreach([['甜度', $drinks['sugar']], ['冰塊', $drinks['ice']], ['最常見組合', $drinks['combos']], ['加料', $drinks['toppings']]] as [$label, $rows])
                    <div>
                        <h3 class="text-[13px] font-medium text-ink-2 mb-3">{{ $label }}</h3>
                        @include('admin.stats.partials.hbars', ['rows' => $rows->map(fn ($r) => [
                            'label' => $r['label'], 'value' => $r['quantity'], 'text' => $r['quantity'].' 杯', 'sub' => number_format($r['share'], 0).'%',
                        ])])
                    </div>
                @endforeach
            </div>
        </section>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <section class="{{ $section }}">
                <div class="flex items-baseline justify-between mb-4"><h2 class="{{ $h2 }}">下單星期</h2><span class="{{ $hint }}">依實際下單時間</span></div>
                @include('admin.stats.partials.hbars', ['rows' => $times['weekday']->map(fn ($r) => [
                    'label' => $r['label'], 'value' => $r['orders'], 'text' => $r['orders'].' 筆',
                ])])
            </section>
            <section class="{{ $section }}">
                <div class="flex items-baseline justify-between mb-4"><h2 class="{{ $h2 }}">下單時段</h2><span class="{{ $hint }}">可用來調整截止時間</span></div>
                @include('admin.stats.partials.hbars', ['rows' => $times['hour']->map(fn ($r) => [
                    'label' => $r['label'], 'value' => $r['orders'], 'text' => $r['orders'].' 筆',
                ])])
            </section>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <section class="{{ $section }}">
                <div class="flex items-baseline justify-between mb-4"><h2 class="{{ $h2 }}">消費排行 Top 10</h2><span class="{{ $hint }}">依金額</span></div>
                @include('admin.stats.partials.hbars', ['rows' => $users['top']->map(fn ($u) => [
                    'label' => $u['name'], 'value' => $u['amount'], 'text' => $money($u['amount']), 'sub' => $u['orders'].' 筆',
                ])])

                <div class="mt-6 pt-4 border-t border-hairline">
                    <h3 class="text-sm font-medium text-ink-2 mb-2">最近 30 天沒有訂餐（{{ $users['inactive']->count() }} 人）</h3>
                    @if($users['inactive']->isEmpty())
                        <p class="text-sm text-ink-3">所有啟用中的用戶最近都有訂餐。</p>
                    @else
                        <p class="text-sm text-ink leading-relaxed">{{ $users['inactive']->pluck('name')->implode('、') }}</p>
                    @endif
                </div>
            </section>

            <section class="{{ $section }}">
                <div class="flex items-baseline justify-between mb-4"><h2 class="{{ $h2 }}">錢包</h2><span class="{{ $hint }}">依交易時間・不分餐廳</span></div>
                <dl class="divide-y divide-hairline text-sm">
                    @foreach([['儲值', $wallet['topup']], ['訂餐扣款', $wallet['deduction']], ['取消退款', $wallet['refund']], ['手動調整（淨額）', $wallet['adjustment']]] as [$label, $value])
                        <div class="flex justify-between py-2.5">
                            <dt class="text-ink-2">{{ $label }}</dt>
                            <dd class="tabular-nums text-ink">{{ $value < 0 ? '−' : '' }}{{ $money(abs($value)) }}</dd>
                        </div>
                    @endforeach
                </dl>
                <div class="mt-4 rounded-[12px] bg-canvas p-4">
                    <p class="text-sm text-ink-2">目前所有用戶錢包餘額合計</p>
                    <p class="text-2xl font-bold text-ink tabular-nums mt-1">{{ $money($wallet['balance']) }}</p>
                    <p class="{{ $hint }} mt-1">代表目前替大家保管、尚未用掉的金額</p>
                </div>
            </section>
        </div>
      </div>
    </x-ui.page>
</x-app-layout>
