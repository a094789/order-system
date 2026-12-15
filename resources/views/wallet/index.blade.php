<x-app-layout>
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
        <h1 class="text-2xl font-bold text-gray-900 dark:text-white mb-6">我的錢包</h1>

        <div class="bg-indigo-600 dark:bg-indigo-700 rounded-2xl p-6 mb-6 text-white">
            <p class="text-sm opacity-80">目前餘額</p>
            <p class="text-4xl font-bold mt-1">NT${{ number_format($user->balance, 0) }}</p>
        </div>

        <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-3">交易明細</h2>

        @php $hasFilters = !empty($dateFrom) || !empty($dateTo) || !empty($type); @endphp
        <div x-data="{ open: {{ $hasFilters ? 'true' : 'false' }} }" class="mb-4">
            <button type="button" @click="open = !open"
                    class="flex items-center gap-2 px-4 py-2 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700/80 transition-all duration-200 shadow-xs">
                <svg class="w-4 h-4 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2a1 1 0 01-.293.707L13 13.414V19a1 1 0 01-.553.894l-4 2A1 1 0 017 21v-7.586L3.293 6.707A1 1 0 013 6V4z"/>
                </svg>
                <span x-text="open ? '收起篩選' : '展開篩選'"></span>
                <svg class="w-4 h-4 text-gray-400 transition-transform duration-200" :class="{ 'rotate-180': open }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                </svg>
            </button>
            <form method="GET" x-show="open" x-transition style="display:none"
                  class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl shadow-xs p-5 mt-3">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">交易日期（起）</label>
                        <input type="date" name="date_from" value="{{ $dateFrom }}"
                               class="w-full border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">交易日期（訖）</label>
                        <input type="date" name="date_to" value="{{ $dateTo }}"
                               class="w-full border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">交易類型</label>
                        <select name="type" class="w-full border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3 py-2 text-sm">
                            <option value="">全部類型</option>
                            <option value="topup"     {{ $type === 'topup'     ? 'selected' : '' }}>儲值</option>
                            <option value="deduction" {{ $type === 'deduction' ? 'selected' : '' }}>扣款</option>
                            <option value="refund"    {{ $type === 'refund'    ? 'selected' : '' }}>退款</option>
                            <option value="adjustment"{{ $type === 'adjustment'? 'selected' : '' }}>調整</option>
                        </select>
                    </div>
                </div>
                <div class="flex gap-3 mt-4 pt-4 border-t border-gray-100 dark:border-gray-700">
                    <button type="submit" class="flex items-center gap-2 px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-sm font-medium transition-colors duration-200">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        開始篩選
                    </button>
                    <a href="{{ route('wallet.index') }}" class="flex items-center gap-2 px-5 py-2 bg-white dark:bg-gray-700 border border-gray-300 dark:border-gray-600 hover:bg-gray-50 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-300 rounded-xl text-sm font-medium transition-colors duration-200">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                        重置篩選
                    </a>
                </div>
            </form>
        </div>

        @if($transactions->isEmpty())
            <p class="text-gray-500 dark:text-gray-400">{{ $hasFilters ? '找不到符合篩選條件的交易記錄。' : '尚無交易記錄。' }}</p>
        @else
            <div class="flex justify-end items-center gap-2 mb-3">
                <span class="text-sm text-gray-500 dark:text-gray-400">每頁顯示：</span>
                <select onchange="changePerPage(this.value)" class="border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3 py-1.5 text-sm">
                    <option value="10"  {{ (!($perPageAll??false)&&($perPage??10)==10)  ? 'selected' : '' }}>10 筆</option>
                    <option value="20"  {{ (!($perPageAll??false)&&($perPage??10)==20)  ? 'selected' : '' }}>20 筆</option>
                    <option value="50"  {{ (!($perPageAll??false)&&($perPage??10)==50)  ? 'selected' : '' }}>50 筆</option>
                    <option value="all" {{ ($perPageAll??false) ? 'selected' : '' }}>全部顯示</option>
                </select>
            </div>

            <div class="space-y-2">
                @foreach($transactions as $tx)
                    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-4 flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            @if($tx->type === 'topup')
                                <span class="bg-green-100 dark:bg-green-900 text-green-700 dark:text-green-300 text-xs px-2 py-0.5 rounded-full font-medium whitespace-nowrap">儲值</span>
                            @elseif($tx->type === 'deduction')
                                <span class="bg-red-100 dark:bg-red-900 text-red-700 dark:text-red-300 text-xs px-2 py-0.5 rounded-full font-medium whitespace-nowrap">扣款</span>
                            @elseif($tx->type === 'refund')
                                <span class="bg-sky-100 dark:bg-sky-900 text-sky-700 dark:text-sky-300 text-xs px-2 py-0.5 rounded-full font-medium whitespace-nowrap">退款</span>
                            @else
                                <span class="bg-yellow-100 dark:bg-yellow-900 text-yellow-700 dark:text-yellow-300 text-xs px-2 py-0.5 rounded-full font-medium whitespace-nowrap">調整</span>
                            @endif
                            <div>
                                <p class="text-sm text-gray-700 dark:text-gray-300">{{ $tx->note ?: '—' }}</p>
                                <p class="text-xs text-gray-400 dark:text-gray-500">{{ $tx->created_at->format('Y/m/d H:i') }}@if($tx->creator) ・{{ $tx->creator->name }}@endif</p>
                            </div>
                        </div>
                        <span class="font-bold {{ $tx->amount >= 0 ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' }} whitespace-nowrap">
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
</x-app-layout>

<script>
function changePerPage(val) {
    const url = new URL(window.location.href);
    url.searchParams.set('per_page', val);
    window.location.href = url.toString();
}
</script>