<x-app-layout>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
        <h1 class="text-2xl font-bold text-gray-900 dark:text-white mb-6">操作紀錄</h1>

        @php $hasFilters = !empty($search) || !empty($dateFrom) || !empty($dateTo) || !empty($action); @endphp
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
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">搜尋（姓名／帳號／描述）</label>
                        <input type="text" name="search" value="{{ $search ?? '' }}" placeholder="輸入關鍵字..."
                               class="w-full border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">日期（起）</label>
                        <input type="date" name="date_from" value="{{ $dateFrom ?? '' }}"
                               class="w-full border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">日期（訖）</label>
                        <input type="date" name="date_to" value="{{ $dateTo ?? '' }}"
                               class="w-full border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">操作類型</label>
                        <select name="action" class="w-full border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3 py-2 text-sm">
                            <option value="" {{ ($action ?? '') === '' ? 'selected' : '' }}>全部類型</option>
                            <option value="create" {{ ($action ?? '') === 'create' ? 'selected' : '' }}>新增</option>
                            <option value="update" {{ ($action ?? '') === 'update' ? 'selected' : '' }}>修改</option>
                            <option value="delete" {{ ($action ?? '') === 'delete' ? 'selected' : '' }}>刪除</option>
                        </select>
                    </div>
                </div>
                <div class="flex gap-3 mt-4 pt-4 border-t border-gray-100 dark:border-gray-700">
                    <button type="submit" class="flex items-center gap-2 px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-sm font-medium transition-colors duration-200">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        開始篩選
                    </button>
                    <a href="{{ route('admin.activity-logs.index') }}" class="flex items-center gap-2 px-5 py-2 bg-white dark:bg-gray-700 border border-gray-300 dark:border-gray-600 hover:bg-gray-50 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-300 rounded-xl text-sm font-medium transition-colors duration-200">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                        重置篩選
                    </a>
                </div>
            </form>
        </div>

        @if($logs->isEmpty())
            <p class="text-gray-500 dark:text-gray-400 py-4">
                @if($search || $dateFrom || $dateTo || $action)找不到符合條件的紀錄。@else尚無操作紀錄。@endif
            </p>
        @else
            <div class="flex justify-end items-center gap-2 mb-3">
                <span class="text-sm text-gray-500 dark:text-gray-400">每頁顯示：</span>
                <select onchange="changePerPage(this.value)" class="border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3 py-1.5 text-sm">
                    <option value="20"  {{ (!($perPageAll??false)&&($perPage??20)==20)  ? 'selected' : '' }}>20 筆</option>
                    <option value="50"  {{ (!($perPageAll??false)&&($perPage??20)==50)  ? 'selected' : '' }}>50 筆</option>
                    <option value="100" {{ (!($perPageAll??false)&&($perPage??20)==100) ? 'selected' : '' }}>100 筆</option>
                    <option value="all" {{ ($perPageAll??false) ? 'selected' : '' }}>全部顯示</option>
                </select>
            </div>
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 dark:bg-gray-700 text-gray-500 dark:text-gray-400 text-xs uppercase">
                        <tr>
                            <th class="px-4 py-3 text-left whitespace-nowrap">時間</th>
                            <th class="px-4 py-3 text-left">操作者</th>
                            <th class="px-4 py-3 text-left">類型</th>
                            <th class="px-4 py-3 text-left">描述</th>
                            <th class="px-4 py-3 text-left hidden sm:table-cell whitespace-nowrap">IP 位址</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        @foreach($logs as $log)
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <p class="text-xs text-gray-700 dark:text-gray-300">{{ $log->created_at->format('Y/m/d') }}</p>
                                    <p class="text-xs text-gray-400 dark:text-gray-500">{{ $log->created_at->format('H:i:s') }}</p>
                                </td>
                                <td class="px-4 py-3">
                                    <p class="font-medium text-gray-900 dark:text-white">{{ $log->user_name ?? '(已刪除)' }}</p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">{{ $log->user_email }}</p>
                                </td>
                                <td class="px-4 py-3">
                                    @if($log->action === 'create')
                                        <span class="bg-green-100 dark:bg-green-900 text-green-700 dark:text-green-300 text-xs px-2 py-0.5 rounded-full whitespace-nowrap">新增</span>
                                    @elseif($log->action === 'update')
                                        <span class="bg-blue-100 dark:bg-blue-900 text-blue-700 dark:text-blue-300 text-xs px-2 py-0.5 rounded-full whitespace-nowrap">修改</span>
                                    @else
                                        <span class="bg-red-100 dark:bg-red-900 text-red-700 dark:text-red-300 text-xs px-2 py-0.5 rounded-full whitespace-nowrap">刪除</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-gray-700 dark:text-gray-300">{{ $log->description }}</td>
                                <td class="px-4 py-3 text-xs text-gray-400 dark:text-gray-500 hidden sm:table-cell whitespace-nowrap">{{ $log->ip_address ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if(!($perPageAll??false))
                <div class="mt-4">{{ $logs->links() }}</div>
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