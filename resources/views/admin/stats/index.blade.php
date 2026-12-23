<x-app-layout title="數據統計">
    @php
        $section = 'ui-card-pad';
        $h2 = 'text-[15px] font-semibold text-ink';
        $hint = 'text-[13px] text-ink-2';
        $money = fn ($v) => '$'.number_format($v, 0);
        $tiles = [
            ['key' => 'orders', 'label' => '訂單數', 'fmt' => fn ($v) => number_format($v)],
            ['key' => 'revenue', 'label' => '營業額', 'fmt' => $money],
            ['key' => 'users', 'label' => '訂餐人數', 'fmt' => fn ($v) => number_format($v)],
            ['key' => 'average', 'label' => '平均每筆', 'fmt' => $money],
        ];
    @endphp

    <x-ui.page :back="route('admin.dashboard')" back-label="後台"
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
                    <p class="text-[24px] leading-tight font-semibold tracking-tight text-ink mt-0.5 num">{{ ($tile['fmt'])($summary['now'][$tile['key']]) }}</p>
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
            <p class="{{ $hint }} -mt-3 ">另有 {{ $summary['cancelled'] }} 筆已取消的訂單未列入統計。</p>
        @endif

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

        {{-- 錢包 --}}
        <section class="{{ $section }}">
            <div class="flex items-baseline justify-between mb-4"><h2 class="{{ $h2 }}">錢包</h2><span class="{{ $hint }}">依交易時間・不分餐廳</span></div>
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">
                <dl class="divide-y divide-hairline text-[14px]">
                    @foreach([['儲值', $wallet['topup']], ['訂餐扣款', $wallet['deduction']], ['取消退款', $wallet['refund']], ['手動調整（淨額）', $wallet['adjustment']]] as [$label, $value])
                        <div class="flex justify-between py-2.5">
                            <dt class="text-ink-2">{{ $label }}</dt>
                            <dd class="num text-ink">{{ $value < 0 ? '−' : '' }}{{ $money(abs($value)) }}</dd>
                        </div>
                    @endforeach
                </dl>
                <div class="rounded-[10px] bg-canvas p-4">
                    <p class="text-[14px] text-ink-2">目前所有用戶錢包餘額合計</p>
                    <p class="text-[24px] font-semibold text-ink num mt-1">{{ $money($wallet['balance']) }}</p>
                    <p class="{{ $hint }} mt-1">代表目前替大家保管、尚未用掉的金額</p>
                </div>
            </div>
        </section>
      </div>
    </x-ui.page>
</x-app-layout>
