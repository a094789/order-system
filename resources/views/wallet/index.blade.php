<x-app-layout title="我的錢包">
    @php
        $hasFilters = !empty($dateFrom) || !empty($dateTo) || !empty($type);
        $types = [
            'topup' => ['儲值', 'is-go'],
            'deduction' => ['扣款', ''],
            'refund' => ['退款', 'is-tint'],
            'adjustment' => ['調整', 'is-warn'],
        ];
    @endphp
    <x-ui.page title="我的錢包">
        <section class="ui-card-pad mb-8">
            <p class="text-[13px] font-medium text-ink-2">目前餘額</p>
            <p @class(['mt-0.5 text-[40px] leading-tight font-bold tracking-tight num', 'text-ink' => $user->balance >= 0, 'text-stop' => $user->balance < 0])>${{ number_format($user->balance, 0) }}</p>
        </section>

        <h2 class="px-1 mb-3 text-[20px] font-semibold text-ink">交易明細</h2>

        <x-ui.filter :reset="route('wallet.index')" :active="$hasFilters">
            <div>
                <label for="f-from" class="ui-label">交易日期（起）</label>
                <input id="f-from" type="date" name="date_from" value="{{ $dateFrom }}" class="ui-input">
            </div>
            <div>
                <label for="f-to" class="ui-label">交易日期（訖）</label>
                <input id="f-to" type="date" name="date_to" value="{{ $dateTo }}" class="ui-input">
            </div>
            <div>
                <label for="f-type" class="ui-label">交易類型</label>
                <select id="f-type" name="type" class="ui-input">
                    <option value="">全部類型</option>
                    @foreach($types as $value => [$label])
                        <option value="{{ $value }}" @selected($type === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            @unless($transactions->isEmpty())
                <x-slot:trailing>
                    <x-ui.per-page :per-page="$perPage ?? 10" :all="$perPageAll ?? false" />
                </x-slot:trailing>
            @endunless
        </x-ui.filter>

        @if($transactions->isEmpty())
            <x-ui.empty>{{ $hasFilters ? '找不到符合篩選條件的交易記錄。' : '還沒有交易記錄。' }}</x-ui.empty>
        @else
            <div class="ui-card">
                @foreach($transactions as $tx)
                    @php [$label, $tone] = $types[$tx->type] ?? ['調整', 'is-warn']; @endphp
                    <div class="ui-row flex items-center gap-3">
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-2">
                                <span class="ui-badge {{ $tone }}">{{ $label }}</span>
                                <p class="text-[15px] text-ink truncate">{{ $tx->note ?: '—' }}</p>
                            </div>
                            <p class="mt-0.5 text-[13px] text-ink-2 num">{{ $tx->created_at->format('Y/n/j H:i') }}@if($tx->creator)・{{ $tx->creator->name }}@endif</p>
                        </div>
                        <p @class(['text-[17px] font-semibold num shrink-0', 'text-go' => $tx->amount >= 0, 'text-ink' => $tx->amount < 0])>
                            {{ $tx->amount >= 0 ? '+' : '−' }}${{ number_format(abs($tx->amount), 0) }}
                        </p>
                    </div>
                @endforeach
            </div>

            @if(!($perPageAll ?? false))
                <div class="mt-5">{{ $transactions->links() }}</div>
            @endif
        @endif
    </x-ui.page>
</x-app-layout>
