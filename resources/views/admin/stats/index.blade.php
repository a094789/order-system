<x-app-layout title="數據統計">
    @php
        $section = 'bg-white dark:bg-gray-800 rounded-xl shadow-sm p-5';
        $h2 = 'font-semibold text-gray-900 dark:text-white';
        $hint = 'text-xs text-gray-400 dark:text-gray-500';
        $money = fn ($v) => 'NT$'.number_format($v, 0);
        $tiles = [
            ['key' => 'orders', 'label' => '訂單數', 'fmt' => fn ($v) => number_format($v)],
            ['key' => 'revenue', 'label' => '營業額', 'fmt' => $money],
            ['key' => 'users', 'label' => '訂餐人數', 'fmt' => fn ($v) => number_format($v)],
            ['key' => 'average', 'label' => '平均每筆', 'fmt' => $money],
        ];
        $dailyData = $daily->map(fn ($d) => ['label' => $d['label'], 'orders' => $d['orders'], 'revenue' => $d['revenue']])->values();
    @endphp

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold text-gray-900 dark:text-white">數據統計</h1>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                    {{ \Illuminate\Support\Carbon::parse($filters['from'])->format('Y/m/d') }} – {{ \Illuminate\Support\Carbon::parse($filters['to'])->format('Y/m/d') }}
                    ・依用餐日計算，不含已取消的訂單
                </p>
            </div>
        </div>

        {{-- 篩選：一列 --}}
        <form method="GET" action="{{ route('admin.stats.index') }}" x-data="{ preset: @js($filters['preset']) }"
              class="{{ $section }} !p-4 flex flex-wrap items-end gap-3">
            <label class="text-sm">
                <span class="block text-gray-500 dark:text-gray-400 mb-1">期間</span>
                <select name="preset" x-model="preset" class="border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3 py-2">
                    @foreach($presets as $value => $label)
                        <option value="{{ $value }}" @selected($filters['preset'] === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label class="text-sm" x-show="preset === 'custom'" x-cloak>
                <span class="block text-gray-500 dark:text-gray-400 mb-1">從</span>
                <input type="date" name="from" value="{{ $filters['from'] }}" class="border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3 py-2">
            </label>
            <label class="text-sm" x-show="preset === 'custom'" x-cloak>
                <span class="block text-gray-500 dark:text-gray-400 mb-1">到</span>
                <input type="date" name="to" value="{{ $filters['to'] }}" class="border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3 py-2">
            </label>
            <label class="text-sm">
                <span class="block text-gray-500 dark:text-gray-400 mb-1">餐廳</span>
                <select name="restaurant_id" class="border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3 py-2">
                    <option value="">全部餐廳</option>
                    @foreach($restaurants as $r)
                        <option value="{{ $r->id }}" @selected($filters['restaurant_id'] === $r->id)>{{ $r->name }}{{ $r->trashed() ? '（已刪除）' : '' }}</option>
                    @endforeach
                </select>
            </label>
            <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium px-4 py-2 rounded-lg">套用</button>
            <a href="{{ route('admin.stats.export', request()->only('preset', 'from', 'to', 'restaurant_id')) }}"
               class="ml-auto border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700 text-sm font-medium px-4 py-2 rounded-lg">
                匯出訂單明細 CSV
            </a>
        </form>

        {{-- 總覽 --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            @foreach($tiles as $tile)
                @php($change = $summary['change'][$tile['key']])
                <div class="{{ $section }}">
                    <p class="text-sm text-gray-500 dark:text-gray-400">{{ $tile['label'] }}</p>
                    <p class="text-3xl font-bold text-gray-900 dark:text-white mt-1 tabular-nums">{{ ($tile['fmt'])($summary['now'][$tile['key']]) }}</p>
                    <p class="text-xs mt-1 {{ $change === null ? 'text-gray-400 dark:text-gray-500' : ($change >= 0 ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400') }}"
                       title="與前一段期間 {{ $summary['previousLabel'] }} 比較">
                        @if($change === null)
                            前期（{{ $summary['previousLabel'] }}）無資料
                        @else
                            {{ $change >= 0 ? '▲' : '▼' }} {{ number_format(abs($change), 1) }}%
                            <span class="text-gray-400 dark:text-gray-500">vs {{ $summary['previousLabel'] }}</span>
                        @endif
                    </p>
                </div>
            @endforeach
        </div>
        @if($summary['cancelled'])
            <p class="{{ $hint }} -mt-3">另有 {{ $summary['cancelled'] }} 筆已取消（已退款）的訂單未列入統計。</p>
        @endif

        {{-- 每日趨勢：一次只看一個指標，避免雙 Y 軸 --}}
        <section class="{{ $section }}" x-data="{ metric: 'revenue', hover: null, data: @js($dailyData),
                get max() { return Math.max(1, ...this.data.map(d => d[this.metric])); },
                fmt(v) { return this.metric === 'revenue' ? 'NT$' + Math.round(v).toLocaleString() : v + ' 筆'; } }">
            <div class="flex flex-wrap items-baseline justify-between gap-3 mb-4">
                <h2 class="{{ $h2 }}">每日趨勢</h2>
                <div class="inline-flex rounded-lg border border-gray-300 dark:border-gray-600 p-0.5 text-sm" role="group" aria-label="指標">
                    <button type="button" @click="metric = 'revenue'" :class="metric === 'revenue' ? 'bg-gray-100 dark:bg-gray-700 text-gray-900 dark:text-white' : 'text-gray-500 dark:text-gray-400'" class="px-3 py-1 rounded-md">營業額</button>
                    <button type="button" @click="metric = 'orders'" :class="metric === 'orders' ? 'bg-gray-100 dark:bg-gray-700 text-gray-900 dark:text-white' : 'text-gray-500 dark:text-gray-400'" class="px-3 py-1 rounded-md">訂單數</button>
                </div>
            </div>

            <div class="relative">
                <div class="absolute right-0 -top-1 {{ $hint }}" x-text="'最高 ' + fmt(max)"></div>
                <div class="flex items-end gap-[2px] h-48 pt-5 border-b border-gray-200 dark:border-gray-700" @mouseleave="hover = null">
                    <template x-for="(d, i) in data" :key="i">
                        <div class="flex-1 h-full flex items-end cursor-default" @mouseenter="hover = i" @focus="hover = i" tabindex="0"
                             :aria-label="d.label + '：' + fmt(d[metric])">
                            <div class="w-full rounded-t-[4px] transition-colors"
                                 :class="hover === i ? 'bg-indigo-700 dark:bg-indigo-300' : 'bg-indigo-500 dark:bg-indigo-400'"
                                 :style="{ height: (d[metric] / max * 100) + '%', minHeight: d[metric] > 0 ? '2px' : '0' }"></div>
                        </div>
                    </template>
                </div>
                <div class="flex justify-between mt-1 {{ $hint }}">
                    <span x-text="data[0]?.label"></span>
                    <span x-text="data[data.length - 1]?.label"></span>
                </div>
                <div x-show="hover !== null" x-cloak :style="hover !== null && { left: Math.min(90, Math.max(10, (hover + 0.5) / data.length * 100)) + '%' }"
                     class="absolute -top-2 -translate-x-1/2 bg-gray-900 dark:bg-gray-100 text-white dark:text-gray-900 text-xs rounded-lg px-3 py-2 shadow-lg pointer-events-none whitespace-nowrap">
                    <template x-if="hover !== null">
                        <div>
                            <div class="font-medium" x-text="data[hover].label"></div>
                            <div x-text="'營業額 NT$' + Math.round(data[hover].revenue).toLocaleString() + '・' + data[hover].orders + ' 筆'"></div>
                        </div>
                    </template>
                </div>
            </div>

            <details class="mt-4 text-sm">
                <summary class="cursor-pointer text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200">以表格檢視</summary>
                <div class="mt-2 max-h-72 overflow-y-auto">
                    <table class="w-full">
                        <thead class="text-xs text-gray-400 dark:text-gray-500 sticky top-0 bg-white dark:bg-gray-800">
                            <tr><th class="text-left py-1 font-medium">日期</th><th class="text-right py-1 font-medium">訂單</th><th class="text-right py-1 font-medium">營業額</th></tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700 text-gray-700 dark:text-gray-300 tabular-nums">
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
                        <h3 class="text-sm font-medium text-gray-500 dark:text-gray-400 mb-3">{{ $label }}</h3>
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

                <div class="mt-6 pt-4 border-t border-gray-100 dark:border-gray-700">
                    <h3 class="text-sm font-medium text-gray-500 dark:text-gray-400 mb-2">最近 30 天沒有訂餐（{{ $users['inactive']->count() }} 人）</h3>
                    @if($users['inactive']->isEmpty())
                        <p class="text-sm text-gray-400 dark:text-gray-500">所有啟用中的用戶最近都有訂餐。</p>
                    @else
                        <p class="text-sm text-gray-700 dark:text-gray-300 leading-relaxed">{{ $users['inactive']->pluck('name')->implode('、') }}</p>
                    @endif
                </div>
            </section>

            <section class="{{ $section }}">
                <div class="flex items-baseline justify-between mb-4"><h2 class="{{ $h2 }}">錢包</h2><span class="{{ $hint }}">依交易時間・不分餐廳</span></div>
                <dl class="divide-y divide-gray-100 dark:divide-gray-700 text-sm">
                    @foreach([['儲值', $wallet['topup']], ['訂餐扣款', $wallet['deduction']], ['取消退款', $wallet['refund']], ['手動調整（淨額）', $wallet['adjustment']]] as [$label, $value])
                        <div class="flex justify-between py-2.5">
                            <dt class="text-gray-600 dark:text-gray-400">{{ $label }}</dt>
                            <dd class="tabular-nums text-gray-900 dark:text-white">{{ $value < 0 ? '−' : '' }}{{ $money(abs($value)) }}</dd>
                        </div>
                    @endforeach
                </dl>
                <div class="mt-4 rounded-lg bg-gray-50 dark:bg-gray-700/50 p-4">
                    <p class="text-sm text-gray-500 dark:text-gray-400">目前所有用戶錢包餘額合計</p>
                    <p class="text-2xl font-bold text-gray-900 dark:text-white tabular-nums mt-1">{{ $money($wallet['balance']) }}</p>
                    <p class="{{ $hint }} mt-1">代表目前替大家保管、尚未用掉的金額</p>
                </div>
            </section>
        </div>
    </div>
</x-app-layout>
