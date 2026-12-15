<x-app-layout>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
        <h1 class="text-2xl font-bold text-gray-900 dark:text-white mb-6">儲值管理</h1>

        <div class="grid lg:grid-cols-5 gap-6">
            {{-- 儲值表單 --}}
            <div class="lg:col-span-2 bg-white dark:bg-gray-800 rounded-xl shadow-sm p-5">
                <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">儲值 / 沖帳</h2>
                <form method="POST" action="{{ route('admin.wallet.store') }}" onsubmit="this.querySelectorAll('[type=submit]').forEach(b => b.disabled = true)" class="space-y-4" x-data="walletPicker()">
                    @csrf
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">選擇用戶 <span class="text-red-500">*</span></label>
                        <div class="relative">
                            <button type="button" @click="open = !open" class="w-full flex items-center justify-between border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3 py-2 text-sm">
                                <span x-text="selectedLabel || '請選擇用戶'"></span>
                                <svg class="w-4 h-4 text-gray-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </button>
                            <input type="hidden" name="user_id" :value="selectedId">
                            <div x-show="open" @click.outside="open = false" class="absolute z-10 w-full mt-1 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-600 rounded-lg shadow-lg">
                                <input type="text" x-model="query" placeholder="搜尋姓名或 Email..." class="w-full px-3 py-2 text-sm border-b border-gray-200 dark:border-gray-600 bg-white dark:bg-gray-800 text-gray-900 dark:text-white rounded-t-lg">
                                <ul class="max-h-56 overflow-y-auto">
                                    <template x-for="u in filtered()" :key="u.id">
                                        <li @click="select(u)" class="px-3 py-2 cursor-pointer hover:bg-gray-100 dark:hover:bg-gray-700">
                                            <div class="flex justify-between items-center">
                                                <div>
                                                    <span class="text-sm font-medium text-gray-900 dark:text-white" x-text="u.name"></span>
                                                    <span x-show="u.role === 'admin'" class="ml-1 bg-purple-100 dark:bg-purple-900 text-purple-700 dark:text-purple-300 text-xs px-1.5 py-0.5 rounded-sm">[管理員]</span>
                                                    <p class="text-xs text-gray-500 dark:text-gray-400" x-text="u.email"></p>
                                                </div>
                                                <span class="text-xs text-gray-600 dark:text-gray-400 ml-2" x-text="'NT$' + Math.round(u.balance)"></span>
                                            </div>
                                        </li>
                                    </template>
                                    <li x-show="filtered().length === 0" class="px-3 py-2 text-sm text-gray-400">無符合結果</li>
                                </ul>
                                <button x-show="selectedId" type="button" @click="clear()" class="w-full px-3 py-2 text-xs text-red-500 hover:bg-gray-50 dark:hover:bg-gray-700 border-t border-gray-200 dark:border-gray-600">清除選擇</button>
                            </div>
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">金額 <span class="text-red-500">*</span></label>
                        <input type="number" name="amount" value="{{ old('amount') }}" step="1" placeholder="正數儲值，負數扣款" required class="w-full border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3 py-2 text-sm">
                        <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">輸入負值可進行多退少補。</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">備註</label>
                        <input type="text" name="note" value="{{ old('note') }}" class="w-full border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3 py-2 text-sm">
                    </div>
                    <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white py-2 rounded-lg text-sm font-medium">確認操作</button>
                </form>
            </div>

            {{-- 交易紀錄 --}}
            <div class="lg:col-span-3">
                <div class="flex justify-between items-center mb-3">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white">交易紀錄</h2>
                </div>
                @php $hasWalletFilters = !empty($search) || !empty($dateFrom) || !empty($dateTo); @endphp
                <div x-data="{ open: {{ $hasWalletFilters ? 'true' : 'false' }} }" class="mb-3">
                    <button type="button" @click="open = !open"
                            class="flex items-center gap-2 px-3 py-1.5 bg-white dark:bg-gray-700 border border-gray-200 dark:border-gray-600 rounded-xl text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-600 transition-all duration-200 shadow-xs">
                        <svg class="w-4 h-4 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2a1 1 0 01-.293.707L13 13.414V19a1 1 0 01-.553.894l-4 2A1 1 0 017 21v-7.586L3.293 6.707A1 1 0 013 6V4z"/>
                        </svg>
                        <span x-text="open ? '收起篩選' : '展開篩選'"></span>
                        <svg class="w-4 h-4 text-gray-400 transition-transform duration-200" :class="{ 'rotate-180': open }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>
                    <form method="GET" x-show="open" x-transition style="display:none"
                          class="bg-gray-50 dark:bg-gray-700/50 border border-gray-200 dark:border-gray-600 rounded-xl p-4 mt-2 space-y-3">
                        <div>
                            <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">搜尋用戶</label>
                            <input type="text" name="search" value="{{ $search ?? '' }}" placeholder="姓名或 Email..."
                                   class="w-full border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">交易日期（起）</label>
                            <input type="date" name="date_from" value="{{ $dateFrom ?? '' }}"
                                   class="w-full border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">交易日期（訖）</label>
                            <input type="date" name="date_to" value="{{ $dateTo ?? '' }}"
                                   class="w-full border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3 py-2 text-sm">
                        </div>
                        <div class="flex gap-2 pt-1">
                            <button type="submit" class="flex items-center gap-1.5 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-sm font-medium transition-colors duration-200">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                開始篩選
                            </button>
                            <a href="{{ route('admin.wallet.index') }}" class="flex items-center gap-1.5 px-4 py-2 bg-white dark:bg-gray-700 border border-gray-300 dark:border-gray-600 hover:bg-gray-50 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-300 rounded-xl text-sm font-medium transition-colors duration-200">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                重置
                            </a>
                        </div>
                    </form>
                </div>
                <div class="flex justify-end items-center gap-2 mb-3">
                    <span class="text-sm text-gray-500 dark:text-gray-400">每頁顯示：</span>
                    <select onchange="changePerPage(this.value)" class="border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3 py-1.5 text-sm">
                        <option value="10"  {{ (!($perPageAll??false)&&($perPage??10)==10)  ? 'selected' : '' }}>10 筆</option>
                        <option value="20"  {{ (!($perPageAll??false)&&($perPage??10)==20)  ? 'selected' : '' }}>20 筆</option>
                        <option value="50"  {{ (!($perPageAll??false)&&($perPage??10)==50)  ? 'selected' : '' }}>50 筆</option>
                        <option value="100" {{ (!($perPageAll??false)&&($perPage??10)==100) ? 'selected' : '' }}>100 筆</option>
                        <option value="all" {{ ($perPageAll??false) ? 'selected' : '' }}>全部顯示</option>
                    </select>
                </div>

                @if($transactions->isEmpty())
                    <p class="text-gray-500 dark:text-gray-400">@if($search)找不到符合「{{ $search }}」的交易記錄。@else尚無交易記錄。@endif</p>
                @else
                    <div class="space-y-2">
                        @foreach($transactions as $tx)
                            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-3 flex items-center justify-between">
                                <div class="flex items-center gap-3">
                                    @if($tx->type === 'topup')
                                        <span class="bg-green-100 dark:bg-green-900 text-green-700 dark:text-green-300 text-xs px-2 py-0.5 rounded-full whitespace-nowrap">儲值</span>
                                    @elseif($tx->type === 'deduction')
                                        <span class="bg-red-100 dark:bg-red-900 text-red-700 dark:text-red-300 text-xs px-2 py-0.5 rounded-full whitespace-nowrap">扣款</span>
                                    @elseif($tx->type === 'refund')
                                        <span class="bg-sky-100 dark:bg-sky-900 text-sky-700 dark:text-sky-300 text-xs px-2 py-0.5 rounded-full whitespace-nowrap">退款</span>
                                    @else
                                        <span class="bg-yellow-100 dark:bg-yellow-900 text-yellow-700 dark:text-yellow-300 text-xs px-2 py-0.5 rounded-full whitespace-nowrap">調整</span>
                                    @endif
                                    <div>
                                        <p class="text-sm font-medium text-gray-900 dark:text-white">{{ $tx->user->name }}</p>
                                        <p class="text-xs text-gray-500 dark:text-gray-400">{{ $tx->note ?: '—' }}</p>
                                        <p class="text-xs text-gray-400 dark:text-gray-500">{{ $tx->created_at->format('Y/m/d H:i') }}@if($tx->creator) ・{{ $tx->creator->name }}@endif</p>
                                    </div>
                                </div>
                                <span class="font-bold text-sm {{ $tx->amount >= 0 ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' }} whitespace-nowrap">
                                    {{ $tx->amount >= 0 ? '+' : '' }}NT${{ number_format(abs($tx->amount), 0) }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                    @if(!($perPageAll ?? false))
                        <div class="mt-4">{{ $transactions->links() }}</div>
                    @endif
                @endif
            </div>
        </div>
    </div>
</x-app-layout>

<script>
function walletPicker() {
    const users = @json($usersJson);
    const oldId = {{ old('user_id') ? old('user_id') : 'null' }};
    const found = oldId ? users.find(u => u.id === oldId) : null;
    return {
        users,
        open: false,
        query: '',
        selectedId: found ? found.id : null,
        selectedLabel: found ? found.name : '',
        filtered() {
            const q = this.query.toLowerCase();
            return this.users.filter(u => u.name.toLowerCase().includes(q) || u.email.toLowerCase().includes(q));
        },
        select(u) { this.selectedId = u.id; this.selectedLabel = u.name + (u.role === 'admin' ? ' [管理員]' : ''); this.open = false; this.query = ''; },
        clear() { this.selectedId = null; this.selectedLabel = ''; }
    };
}
</script>

<script>
function changePerPage(val) {
    const url = new URL(window.location.href);
    url.searchParams.set('per_page', val);
    window.location.href = url.toString();
}
</script>