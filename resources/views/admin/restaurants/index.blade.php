<x-app-layout>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">餐廳管理</h1>
            <a href="{{ route('admin.restaurants.create') }}" class="bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2 rounded-lg text-sm font-medium">新增餐廳</a>
        </div>

        @php $hasFilters = !empty($search) || ($status ?? '') !== ''; @endphp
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
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">餐廳名稱</label>
                        <input type="text" name="search" value="{{ $search ?? '' }}" placeholder="搜尋餐廳名稱..."
                               class="w-full border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">狀態</label>
                        <select name="status" class="w-full border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3 py-2 text-sm">
                            <option value="" {{ ($status ?? '') === '' ? 'selected' : '' }}>全部狀態</option>
                            <option value="active" {{ ($status ?? '') === 'active' ? 'selected' : '' }}>啟用</option>
                            <option value="inactive" {{ ($status ?? '') === 'inactive' ? 'selected' : '' }}>停用</option>
                        </select>
                    </div>
                </div>
                <div class="flex gap-3 mt-4 pt-4 border-t border-gray-100 dark:border-gray-700">
                    <button type="submit" class="flex items-center gap-2 px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-sm font-medium transition-colors duration-200">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        開始篩選
                    </button>
                    <a href="{{ route('admin.restaurants.index') }}" class="flex items-center gap-2 px-5 py-2 bg-white dark:bg-gray-700 border border-gray-300 dark:border-gray-600 hover:bg-gray-50 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-300 rounded-xl text-sm font-medium transition-colors duration-200">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                        重置篩選
                    </a>
                </div>
            </form>
        </div>

        @if($restaurants->isEmpty())
            <p class="text-gray-500 dark:text-gray-400">@if($search)找不到符合「{{ $search }}」的餐廳。@else尚無餐廳，請新增。@endif</p>
        @else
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
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm overflow-hidden">
                <table class="w-full text-sm table-fixed">
                    <colgroup>
                        <col style="width:33.33%">
                        <col style="width:33.33%">
                        <col style="width:33.33%">
                    </colgroup>
                    <thead class="bg-gray-50 dark:bg-gray-700 text-gray-500 dark:text-gray-400 text-xs uppercase">
                        <tr>
                            <th class="px-4 py-3 text-left">餐廳名稱</th>
                            <th class="px-4 py-3 text-left">狀態</th>
                            <th class="px-4 py-3 text-center">操作</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        @foreach($restaurants as $restaurant)
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        @if($restaurant->image_path)
                                            <img src="{{ Storage::url($restaurant->image_path) }}"
                                                 class="w-10 h-10 rounded-lg object-cover shrink-0 cursor-zoom-in hover:opacity-80 transition"
                                                 onclick="openLightbox('{{ Storage::url($restaurant->image_path) }}', '{{ addslashes($restaurant->name) }}')">
                                        @endif
                                        <div class="min-w-0">
                                            <p class="font-medium text-gray-900 dark:text-white truncate">{{ $restaurant->name }}</p>
                                            @if($restaurant->description)
                                                <p class="text-xs text-gray-500 dark:text-gray-400 truncate">{{ $restaurant->description }}</p>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    @if($restaurant->is_active)
                                        <span class="bg-green-100 dark:bg-green-900 text-green-700 dark:text-green-300 text-xs px-2 py-0.5 rounded-full">啟用</span>
                                    @else
                                        <span class="bg-gray-100 dark:bg-gray-700 text-gray-500 dark:text-gray-400 text-xs px-2 py-0.5 rounded-full">停用</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center justify-center gap-2">
                                        {{-- 菜單 --}}
                                        <a href="{{ route('admin.restaurants.menu.index', $restaurant) }}"
                                           title="菜單"
                                           class="inline-flex items-center justify-center w-10 h-10 rounded-xl border border-indigo-200 dark:border-indigo-700 text-indigo-600 dark:text-indigo-400 bg-indigo-50 dark:bg-indigo-900/20 hover:bg-indigo-100 dark:hover:bg-indigo-900/30 hover:border-indigo-300 dark:hover:border-indigo-600 hover:text-indigo-800 dark:hover:text-indigo-300 hover:shadow-md hover:scale-105 focus:outline-hidden focus:ring-2 focus:ring-indigo-500 focus:ring-opacity-50 transition-all duration-200 transform group">
                                            <svg class="w-5 h-5 group-hover:scale-110 transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/>
                                            </svg>
                                        </a>
                                        {{-- 編輯 --}}
                                        <a href="{{ route('admin.restaurants.edit', $restaurant) }}"
                                           title="編輯"
                                           class="inline-flex items-center justify-center w-10 h-10 rounded-xl border border-gray-200 dark:border-gray-600 text-gray-600 dark:text-gray-400 bg-gray-50 dark:bg-gray-700/50 hover:bg-gray-100 dark:hover:bg-gray-700 hover:border-gray-300 dark:hover:border-gray-500 hover:text-gray-800 dark:hover:text-gray-200 hover:shadow-md hover:scale-105 focus:outline-hidden focus:ring-2 focus:ring-gray-500 focus:ring-opacity-50 transition-all duration-200 transform group">
                                            <svg class="w-5 h-5 group-hover:scale-110 transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                            </svg>
                                        </a>
                                        {{-- 刪除 --}}
                                        <form method="POST" action="{{ route('admin.restaurants.destroy', $restaurant) }}" onsubmit="return confirm('確定刪除此餐廳？')" class="contents">
                                            @csrf @method('DELETE')
                                            <button type="submit"
                                                    title="刪除"
                                                    class="inline-flex items-center justify-center w-10 h-10 rounded-xl border border-red-200 dark:border-red-700 text-red-600 dark:text-red-400 bg-red-50 dark:bg-red-900/20 hover:bg-red-100 dark:hover:bg-red-900/30 hover:border-red-300 dark:hover:border-red-600 hover:text-red-800 dark:hover:text-red-300 hover:shadow-md hover:scale-105 focus:outline-hidden focus:ring-2 focus:ring-red-500 focus:ring-opacity-50 transition-all duration-200 transform group">
                                                <svg class="w-5 h-5 group-hover:scale-110 transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                </svg>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if(!($perPageAll??false))
                <div class="mt-4">{{ $restaurants->links() }}</div>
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