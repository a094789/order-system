<x-app-layout title="數據統計">
    @php
        $section = 'ui-card-pad';
        $h2 = 'ui-section !mb-0';
        $hint = 'text-[13px] text-ink-2';
        $money = fn ($v) => '$'.number_format($v, 0);
        $tiles = [
            ['key' => 'orders', 'label' => '訂單數', 'fmt' => fn ($v) => number_format($v)],
            ['key' => 'revenue', 'label' => '營業額', 'fmt' => $money],
            ['key' => 'users', 'label' => '訂餐人數', 'fmt' => fn ($v) => number_format($v)],
            ['key' => 'average', 'label' => '平均每筆', 'fmt' => $money],
        ];
    @endphp

    <x-ui.page :back="route('admin.dashboard')" back-label="後台">
        <x-ui.filter :reset="route('admin.stats.index')" :active="$filters['preset'] !== 'all' || $filters['restaurant_id']" open :cols="3" live="#stats, #export">
            <div class="contents" x-data="{ preset: @js($filters['preset']) }">
                <div>
                    <label for="f-preset" class="ui-label">期間</label>
                    <x-ui.select id="f-preset" name="preset" x-model="preset">
                        @foreach($presets as $value => $label)
                            <option value="{{ $value }}" @selected($filters['preset'] === $value)>{{ $label }}</option>
                        @endforeach
                    </x-ui.select>
                </div>
                <template x-if="preset === 'custom'">
                    <div>
                        <label for="f-range" class="ui-label">日期範圍</label>
                        <x-ui.date-range id="f-range" from="from" to="to" :start="$filters['from']" :end="$filters['to']" placeholder="選擇日期" />
                    </div>
                </template>
                <div>
                    <label for="f-restaurant" class="ui-label">餐廳</label>
                    <x-ui.restaurant-select id="f-restaurant" :restaurants="$restaurants" :value="$filters['restaurant_id']" />
                </div>
            </div>
            <x-slot:trailing>
                <a id="export" href="{{ route('admin.stats.export', request()->only('preset', 'from', 'to', 'restaurant_id')) }}" class="ui-btn"><x-ui.icon name="download" />匯出 CSV</a>
            </x-slot:trailing>
        </x-ui.filter>

      <div id="stats" class="space-y-6" aria-live="polite">
        <p class="{{ $hint }}">{{ \Illuminate\Support\Carbon::parse($filters['from'])->format('Y/n/j') }} – {{ \Illuminate\Support\Carbon::parse($filters['to'])->format('Y/n/j') }}・依用餐日計算，不含已取消的訂單@if($summary['cancelled'])（另有 {{ $summary['cancelled'] }} 筆）@endif</p>

        {{-- 總覽 --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
            @foreach($tiles as $tile)
                @php($change = $summary['change'][$tile['key']])
                <x-ui.stat :label="$tile['label']" :value="($tile['fmt'])($summary['now'][$tile['key']])">
                    {{-- 只有「今年」和去年同期比較 --}}
                    @if($summary['previousLabel'])
                        <p class="text-[13px] mt-1 {{ $change === null ? 'text-ink-3' : ($change >= 0 ? 'text-go' : 'text-stop') }}"
                           title="與 {{ $summary['previousLabel'] }} 比較">
                            @if($change === null)
                                去年同期無資料
                            @else
                                {{ $change >= 0 ? '▲' : '▼' }} {{ number_format(abs($change), 1) }}%
                                <span class="text-ink-3">比去年同期</span>
                            @endif
                        </p>
                    @endif
                </x-ui.stat>
            @endforeach
        </div>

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
      </div>
    </x-ui.page>
</x-app-layout>
