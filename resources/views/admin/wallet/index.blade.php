<x-app-layout title="儲值管理">
    @php
        $hasWalletFilters = !empty($userId) || !empty($dateFrom) || !empty($dateTo);
        $types = ['topup' => ['儲值', 'is-go'], 'deduction' => ['扣款', ''], 'refund' => ['退款', 'is-tint'], 'adjustment' => ['調整', 'is-warn']];
    @endphp
    <x-ui.page :back="route('admin.dashboard')" back-label="後台">
        <div class="grid lg:grid-cols-[22rem_1fr] gap-6 items-start">
            {{-- 儲值／沖帳 --}}
            <section class="lg:sticky lg:top-[82px]">
                {{-- 寬螢幕時和右邊的篩選列同高，兩邊卡片頂端對齊 --}}
                <h2 class="ui-section lg:flex lg:items-center lg:h-9 lg:!mb-4">儲值／沖帳</h2>
                <form method="POST" action="{{ route('admin.wallet.store') }}" onsubmit="this.querySelectorAll('[type=submit]').forEach(b => b.disabled = true)" class="ui-card-pad space-y-5" x-data="walletPicker()">
                    @csrf
                    <div>
                        <label class="ui-label" id="user-pick-label">用戶 <span class="text-stop">*</span></label>
                        <div class="relative">
                            <button type="button" @click="open = !open; $nextTick(() => open && $refs.q.focus())" aria-labelledby="user-pick-label" :aria-expanded="open.toString()"
                                    class="ui-input flex items-center justify-between text-left">
                                <span x-text="selectedLabel || '請選擇用戶'" :class="!selectedLabel && 'text-ink-3'"></span>
                                <svg class="w-4 h-4 text-ink-3 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                            </button>
                            <input type="hidden" name="user_id" :value="selectedId">
                            <div x-show="open" x-cloak x-transition.opacity @click.outside="open = false" @keydown.escape="open = false"
                                 class="absolute z-20 w-full mt-1.5 bg-cell rounded-[10px] ring-1 ring-hairline shadow-[0_12px_32px_rgb(0_0_0/0.2)] overflow-hidden">
                                <div class="p-2 border-b border-hairline">
                                    <input type="search" x-ref="q" x-model="query" placeholder="姓名或電子郵件" class="ui-input !py-1.5">
                                </div>
                                <ul class="max-h-64 overflow-y-auto py-1">
                                    <template x-for="u in filtered()" :key="u.id">
                                        <li>
                                            <button type="button" @click="select(u)" class="w-full flex items-center justify-between gap-3 px-3 py-2 text-left hover:bg-fill">
                                                <span class="min-w-0">
                                                    <span class="block text-[14px] text-ink truncate"><span x-text="u.name"></span><span x-show="u.role === 'admin'" class="ml-1.5 ui-badge is-tint">管理員</span></span>
                                                    <span class="block text-[13px] text-ink-2 truncate" x-text="u.email"></span>
                                                </span>
                                                <span class="text-[13px] text-ink-2 num shrink-0" x-text="'$' + Math.round(u.balance).toLocaleString()"></span>
                                            </button>
                                        </li>
                                    </template>
                                    <li x-show="filtered().length === 0" class="px-3 py-2 text-[14px] text-ink-3">沒有符合的用戶</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                    <div>
                        <label for="w-amount" class="ui-label">金額 <span class="text-stop">*</span></label>
                        <input id="w-amount" type="number" name="amount" x-model="amount" step="1" placeholder="正數儲值，負數扣款" required class="ui-input num">
                        <p class="ui-hint">輸入負數可多退少補。</p>
                    </div>
                    {{-- 餘額預覽 --}}
                    <div x-show="selected" x-cloak class="rounded-[8px] bg-canvas px-3 py-2 text-[14px] flex items-center justify-between">
                        <span class="text-ink-2">餘額</span>
                        <span class="num">
                            <span class="text-ink-2" x-text="selected ? '$' + Math.round(selected.balance).toLocaleString() : ''"></span>
                            <template x-if="after() !== null">
                                <span> → <span class="font-semibold" :class="after() < 0 ? 'text-stop' : 'text-ink'" x-text="'$' + after().toLocaleString()"></span></span>
                            </template>
                        </span>
                    </div>
                    <div>
                        <label for="w-note" class="ui-label">備註</label>
                        <input id="w-note" type="text" name="note" value="{{ old('note') }}" placeholder="例：12 月儲值" class="ui-input">
                    </div>
                    <button type="submit" class="ui-btn ui-btn-primary w-full">確認</button>
                </form>
            </section>

            {{-- 交易紀錄 --}}
            <section class="min-w-0">
                <x-ui.filter :reset="route('admin.wallet.index')" :active="$hasWalletFilters" :cols="2" live="#list">
                    <div>
                        <label for="f-user" class="ui-label">用戶</label>
                        <x-ui.select id="f-user" name="user_id" :searchable="true" search-placeholder="輸入姓名或電子郵件">
                            <option value="">全部用戶</option>
                            @foreach($filterUsers as $u)
                                <option value="{{ $u->id }}" @selected($userId === $u->id)>{{ $u->name }}（{{ $u->email }}）{{ $u->is_active ? '' : '・停用' }}</option>
                            @endforeach
                        </x-ui.select>
                    </div>
                    <div>
                        <label for="f-date" class="ui-label">交易日期</label>
                        <x-ui.date-range id="f-date" from="date_from" to="date_to" :start="$dateFrom" :end="$dateTo" :max="today()->toDateString()" />
                    </div>
                    <x-slot:trailing>
                        <x-ui.per-page :per-page="$perPage ?? 10" :all="$perPageAll ?? false" :options="[10, 20, 50, 100]" />
                    </x-slot:trailing>
                </x-ui.filter>

                <div id="list" aria-live="polite">
                @if($transactions->isEmpty())
                    <x-ui.empty>@if($hasWalletFilters)找不到符合篩選條件的交易記錄。@else還沒有交易記錄。@endif</x-ui.empty>
                @else
                    <div class="ui-card">
                        @foreach($transactions as $tx)
                            @php [$label, $tone] = $types[$tx->type] ?? ['調整', 'is-warn']; @endphp
                            <div class="ui-row flex items-center gap-3">
                                <div class="flex-1 min-w-0">
                                    <p class="flex items-center gap-2">
                                        <span class="ui-badge {{ $tone }}">{{ $label }}</span>
                                        <span class="text-[15px] text-ink truncate">{{ $tx->user->name }}</span>
                                    </p>
                                    <p class="mt-0.5 text-[13px] text-ink-2 truncate">{{ $tx->note ?: '—' }}</p>
                                    <p class="text-[13px] text-ink-3 num">{{ $tx->created_at->format('Y/n/j H:i') }}@if($tx->creator)・{{ $tx->creator->name }}@endif</p>
                                </div>
                                <p @class(['text-[15px] font-semibold num shrink-0', 'text-go' => $tx->amount >= 0, 'text-ink' => $tx->amount < 0])>
                                    {{ $tx->amount >= 0 ? '+' : '−' }}${{ number_format(abs($tx->amount), 0) }}
                                </p>
                            </div>
                        @endforeach
                    </div>
                    @if(!($perPageAll ?? false))
                        <div class="mt-5">{{ $transactions->links() }}</div>
                    @endif
                @endif
                </div>
            </section>
        </div>
    </x-ui.page>
</x-app-layout>

<script>
function walletPicker() {
    const users = @json($usersJson);
    const oldId = @js(old('user_id') ? (int) old('user_id') : null);
    const found = oldId ? users.find(u => u.id === oldId) : null;
    return {
        users,
        open: false,
        query: '',
        selectedId: found ? found.id : null,
        selectedLabel: found ? found.name : '',
        selected: found,
        amount: @js(old('amount', '')),
        filtered() {
            const q = this.query.toLowerCase();
            return this.users.filter(u => u.name.toLowerCase().includes(q) || u.email.toLowerCase().includes(q));
        },
        select(u) { this.selectedId = u.id; this.selected = u; this.selectedLabel = u.name; this.open = false; this.query = ''; },
        clear() { this.selectedId = null; this.selected = null; this.selectedLabel = ''; },
        // 操作後餘額預覽
        after() { const a = parseInt(this.amount, 10); return this.selected && !isNaN(a) ? Math.round(this.selected.balance) + a : null; }
    };
}
</script>
