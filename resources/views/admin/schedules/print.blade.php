{{--
    訂單統計列印單（A4 直式，黑白）。版面在 components/print-sheet。
    上半「品項統計」給叫餐用；下半「訂單明細」給發餐、收款用，可逐筆打勾。
--}}
@php
    $weekDays = ['日', '一', '二', '三', '四', '五', '六'];
    $money = fn ($v) => '$'.number_format((float) $v, 0);
    $restaurant = $schedule->restaurant;
    $total = $schedule->orders->sum('total_amount');
@endphp
<x-print-sheet :title="$restaurant->name.' '.$schedule->number.' 訂單統計'" :close="route('admin.schedules.show', $schedule)">
        <header>
            <div>
                <h1>{{ $restaurant->name }}</h1>
                <p>用餐日 {{ $schedule->date->format('Y/n/j') }}（{{ $weekDays[$schedule->date->dayOfWeek] }}）@if($restaurant->phone)・電話 {{ $restaurant->phone }}@endif</p>
            </div>
            <div class="right">
                <p>訂單編號 {{ $schedule->number }}</p>
                <p>截止 {{ $schedule->orderDeadlineDisplay() }}</p>
            </div>
        </header>

        <p class="totals">
            <span>數量 <b>{{ number_format($items->sum('quantity')) }}</b> 份</span>
            <span>人數 <b>{{ number_format($schedule->orders->pluck('user_id')->unique()->count()) }}</b> 人</span>
            <span>總金額 <b>{{ $money($total) }}</b></span>
        </p>
        @unless($schedule->isDeadlinePassed())
            <p class="note">訂餐尚未截止，數量可能還會變動。</p>
        @endunless
        @if($schedule->pay_separately)
            <p class="note">另外支付：未從錢包扣款，請向每個人收款。</p>
        @endif

        <h2>品項統計</h2>
        <table>
            <thead><tr><th>品項</th><th class="n">數量</th><th class="n">金額</th></tr></thead>
            <tbody>
                @forelse($items as $name => $row)
                    <tr><td>{{ $name }}</td><td class="n qty">{{ $row['quantity'] }}</td><td class="n">{{ $money($row['amount']) }}</td></tr>
                @empty
                    <tr><td colspan="3">還沒有人點餐。</td></tr>
                @endforelse
                <tr class="sum"><td>合計</td><td class="n">{{ $items->sum('quantity') }}</td><td class="n">{{ $money($total) }}</td></tr>
            </tbody>
        </table>

        @if($schedule->orders->isNotEmpty())
            <h2>訂單明細</h2>
            <table>
                <thead>
                    <tr>
                        <th class="name">姓名</th><th>品項</th><th class="n">金額</th>
                        <th class="c">已領</th>@if($schedule->pay_separately)<th class="c">已付</th>@endif
                    </tr>
                </thead>
                <tbody>
                    @foreach($schedule->orders->sortBy(fn ($o) => $o->user->name) as $order)
                        <tr>
                            <td class="name">{{ $order->user->name }}</td>
                            <td>
                                @foreach($order->items as $item)<div>{{ $item->quantity }}× {{ $item->fullName() }}</div>@endforeach
                                @if($order->note)<div class="memo">備註：{{ $order->note }}</div>@endif
                            </td>
                            <td class="n">{{ $money($order->total_amount) }}</td>
                            <td class="c"><span class="box"></span></td>@if($schedule->pay_separately)<td class="c">@if($order->isSettled())✓@else<span class="box"></span>@endif</td>@endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
</x-print-sheet>
