{{--
    訂單統計列印單（A4 直式，黑白）。獨立頁面，不套用網站版面與深色模式。
    上半「品項統計」給叫餐用；下半「訂單明細」給發餐、收款用，可逐筆打勾。
--}}
@php
    $weekDays = ['日', '一', '二', '三', '四', '五', '六'];
    $money = fn ($v) => '$'.number_format((float) $v, 0);
    $restaurant = $schedule->restaurant;
    $total = $schedule->orders->sum('total_amount');
@endphp
<!DOCTYPE html>
<html lang="zh-Hant">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $restaurant->name }} {{ $schedule->number }} 訂單統計</title>
    <style>
        @page { size: A4 portrait; margin: 14mm 13mm; }
        * { box-sizing: border-box; }
        html { background: #e9e9ec; }
        body { margin: 0; color: #111; font: 11pt/1.5 Inter, "Noto Sans TC", "Microsoft JhengHei", "PingFang TC", "Noto Sans CJK TC", sans-serif; }
        .bar { position: sticky; top: 0; display: flex; justify-content: center; gap: 8px; padding: 10px; background: #fff; border-bottom: 1px solid #ddd; }
        .bar button { height: 36px; padding: 0 16px; border: 1px solid #ccc; border-radius: 8px; background: #fff; color: #111; font: inherit; font-size: 14px; font-weight: 500; cursor: pointer; }
        .bar .primary { background: #004098; border-color: #004098; color: #fff; }
        .sheet { max-width: 210mm; margin: 16px auto; padding: 14mm 13mm; background: #fff; }
        header { display: flex; justify-content: space-between; align-items: flex-end; gap: 16px; padding-bottom: 8px; border-bottom: 2px solid #111; }
        h1 { margin: 0; font-size: 18pt; line-height: 1.3; }
        header p { margin: 2px 0 0; }
        .right { text-align: right; white-space: nowrap; }
        .totals { display: flex; flex-wrap: wrap; gap: 4px 28px; margin: 10px 0 0; }
        .totals b { font-size: 13pt; }
        .note { margin: 10px 0 0; padding: 5px 10px; border: 1px solid #111; font-weight: 600; }
        h2 { margin: 18px 0 6px; font-size: 12.5pt; break-after: avoid; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 5px 8px; border: 1px solid #999; text-align: left; vertical-align: top; overflow-wrap: anywhere; }
        th { background: #eee; font-size: 10pt; white-space: nowrap; print-color-adjust: exact; -webkit-print-color-adjust: exact; }
        tr { break-inside: avoid; }
        thead { display: table-header-group; }
        .n { width: 1%; text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
        .c { width: 1%; text-align: center; white-space: nowrap; }
        .name { width: 22%; font-weight: 600; }
        .qty { font-size: 13pt; font-weight: 700; line-height: 1.3; }
        .sum td { font-weight: 700; border-top: 2px solid #111; }
        .memo { font-weight: 600; }
        .box { display: inline-block; width: 13px; height: 13px; border: 1.5px solid #111; vertical-align: -1px; }
        footer { margin-top: 12px; color: #555; font-size: 9pt; }
        @media print {
            html { background: none; }
            .bar { display: none; }
            .sheet { max-width: none; margin: 0; padding: 0; }
        }
        @media screen and (max-width: 640px) {
            .sheet { margin: 0; padding: 16px 12px; }
            header { flex-direction: column; align-items: flex-start; }
            .right { text-align: left; }
        }
    </style>
</head>
<body>
    <div class="bar">
        <button type="button" class="primary" onclick="window.print()">列印</button>
        <button type="button" onclick="window.close(); location.href = @js(route('admin.schedules.show', $schedule))">關閉</button>
    </div>

    <div class="sheet">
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
                            <td class="c"><span class="box"></span></td>@if($schedule->pay_separately)<td class="c"><span class="box"></span></td>@endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        <footer>列印時間 {{ now()->format('Y/n/j H:i') }}</footer>
    </div>

    <script>window.addEventListener('load', () => window.print());</script>
</body>
</html>
