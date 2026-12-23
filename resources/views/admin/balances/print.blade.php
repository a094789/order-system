{{-- 儲值餘額明細列印單，版面在 components/print-sheet --}}
@php
    $heading = $date->format('Y.m.d').' '.config('app.name', '訂餐系統').'儲值餘額明細';
    $num = fn ($v) => number_format((float) $v, 0);
@endphp
<x-print-sheet :title="$heading" :close="route('admin.balances.index', ['date' => $date->toDateString()])">
        <header><h1>{{ $heading }}</h1></header>

        <table class="dense" style="margin-top: 10px">
            <thead>
                <tr><th class="c">No.</th><th>姓名</th><th class="n">儲值金額合計</th><th class="n">消費金額合計</th><th class="n">{{ $dayLabel }}消費金額合計</th><th class="n">餘額</th></tr>
            </thead>
            <tbody>
                @foreach($rows as $row)
                    <tr>
                        <td class="c">{{ $loop->iteration }}</td>
                        <td>{{ $row['name'] }}{{ $row['is_active'] ? '' : '（停用）' }}</td>
                        <td class="n">{{ $num($row['topup']) }}</td>
                        <td class="n">{{ $num($row['spent']) }}</td>
                        <td class="n">{{ $num($row['today']) }}</td>
                        <td @class(['n', 'neg' => (float) $row['balance'] < 0])>{{ $num($row['balance']) }}</td>
                    </tr>
                @endforeach
                <tr class="sum">
                    <td></td><td>合計</td>
                    @foreach(['topup', 'spent', 'today', 'balance'] as $key)<td class="n">{{ $num($totals[$key]) }}</td>@endforeach
                </tr>
            </tbody>
        </table>
</x-print-sheet>
