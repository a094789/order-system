<x-app-layout title="餘額明細">
    @php($money = fn ($v) => ((float) $v < 0 ? '−' : '').'$'.number_format(abs((float) $v), 0))
    <x-ui.page :back="route('admin.dashboard')" back-label="後台" subtitle="儲值合計 − 消費合計 = 餘額。儲值包含手動調整，消費已扣掉退款，不含「另外支付」的訂單。">
        <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
            <form method="GET" action="{{ route('admin.balances.index') }}">
                <label for="b-date" class="ui-label">截至日期</label>
                <x-ui.date-range id="b-date" from="date" :start="$date->toDateString()" :max="today()->toDateString()" single class="w-44" x-on:range="$event.detail.from && $el.closest('form').submit()" />
            </form>
            <a href="{{ route('admin.balances.print', ['date' => $date->toDateString()]) }}" target="_blank" class="ui-btn"><x-ui.icon name="print" />列印明細</a>
        </div>

        <div class="ui-card overflow-x-auto">
            <table class="ui-table max-sm:[&_th]:!px-1.5 max-sm:[&_td]:!px-1.5 max-sm:[&_th]:!text-[11px] max-sm:!text-[12px]">
                <thead>
                    <tr>
                        <th class="max-sm:hidden w-12">No.</th><th>姓名</th>
                        <th class="!text-right">儲值合計</th><th class="!text-right">消費合計</th>
                        <th class="!text-right">{{ $dayLabel }}消費</th><th class="!text-right">餘額</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($rows as $row)
                        <tr>
                            <td class="max-sm:hidden num text-ink-3">{{ $loop->iteration }}</td>
                            <td class="text-ink">{{ $row['name'] }}@unless($row['is_active'])<span class="ml-1.5 ui-badge">停用</span>@endunless</td>
                            <td class="text-right num text-ink-2">{{ $money($row['topup']) }}</td>
                            <td class="text-right num text-ink-2">{{ $money($row['spent']) }}</td>
                            <td @class(['text-right num', 'text-ink' => (float) $row['today'] != 0, 'text-ink-3' => (float) $row['today'] == 0])>{{ $money($row['today']) }}</td>
                            <td @class(['text-right num font-semibold', 'text-stop' => (float) $row['balance'] < 0, 'text-ink' => (float) $row['balance'] >= 0])>{{ $money($row['balance']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="font-semibold text-ink">
                        <td class="max-sm:hidden"></td><td>合計 {{ $rows->count() }} 人</td>
                        @foreach(['topup', 'spent', 'today', 'balance'] as $key)<td class="text-right num">{{ $money($totals[$key]) }}</td>@endforeach
                    </tr>
                </tfoot>
            </table>
        </div>
    </x-ui.page>
</x-app-layout>
