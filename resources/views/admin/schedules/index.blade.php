<x-app-layout>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
        <h1 class="text-2xl font-bold text-gray-900 dark:text-white mb-6">訂餐排程</h1>

        <div class="grid lg:grid-cols-3 gap-6">
            {{-- 新增排程表單 --}}
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-5">
                <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">新增排程</h2>
                <form method="POST" action="{{ route('admin.schedules.store') }}" class="space-y-3" x-data="restaurantPicker()">
                    @csrf
                    <div>
                        <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">餐廳 <span class="text-red-500">*</span></label>
                        <div class="relative">
                            <button type="button" @click="open = !open" class="w-full flex items-center justify-between border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3 py-2 text-sm">
                                <span x-text="selectedName || '請選擇餐廳'"></span>
                                <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </button>
                            <input type="hidden" name="restaurant_id" :value="selectedId">
                            <div x-show="open" @click.outside="open = false" class="absolute z-10 w-full mt-1 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-600 rounded-lg shadow-lg">
                                <input type="text" x-model="query" placeholder="搜尋餐廳..." class="w-full px-3 py-2 text-sm border-b border-gray-200 dark:border-gray-600 bg-white dark:bg-gray-800 text-gray-900 dark:text-white rounded-t-lg">
                                <ul class="max-h-48 overflow-y-auto">
                                    <template x-for="r in filtered()" :key="r.id">
                                        <li @click="select(r)" class="px-3 py-2 text-sm cursor-pointer hover:bg-gray-100 dark:hover:bg-gray-700 text-gray-900 dark:text-white" x-text="r.name"></li>
                                    </template>
                                    <li x-show="filtered().length === 0" class="px-3 py-2 text-sm text-gray-400">無符合結果</li>
                                </ul>
                                <button x-show="selectedId" type="button" @click="clear()" class="w-full px-3 py-2 text-xs text-red-500 hover:bg-gray-50 dark:hover:bg-gray-700 border-t border-gray-200 dark:border-gray-600">清除選擇</button>
                            </div>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">日期 <span class="text-red-500">*</span></label>
                        <input type="date" name="date" id="sched_date" value="{{ old('date', today()->format('Y-m-d')) }}" min="{{ today()->format('Y-m-d') }}" required class="w-full border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3 py-2 text-sm">
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">開始日期（選填）</label>
                            <input type="date" name="order_start_date" id="order_start_date" value="{{ old('order_start_date', today()->format('Y-m-d')) }}" min="{{ today()->format('Y-m-d') }}" onchange="const d=document.getElementById('sched_date');d.min=this.value;if(d.value<this.value)d.value=this.value;syncStartTimeMin();" class="w-full border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">開始時間 <span class="text-red-500">*</span></label>
                            <input type="time" name="order_start" id="order_start_time" value="{{ old('order_start', now()->format('H:i')) }}" required class="w-full border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3 py-2 text-sm">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">截止日期（選填）</label>
                            <input type="date" name="order_deadline_date" value="{{ old('order_deadline_date') }}" class="w-full border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">截止時間 <span class="text-red-500">*</span></label>
                            <input type="time" name="order_deadline" value="{{ old('order_deadline', '10:00') }}" required class="w-full border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3 py-2 text-sm">
                        </div>
                    </div>
                    <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white py-2 rounded-lg text-sm font-medium">建立</button>
                </form>
            </div>

            {{-- 排程列表 --}}
            <div class="lg:col-span-2 space-y-4">

                {{-- 篩選列 --}}
                @php $hasFilters = !empty($search) || !empty($dateFrom) || !empty($dateTo) || ($status ?? '') !== '' || !empty($filterById); @endphp
                <div x-data="{ open: {{ $hasFilters ? 'true' : 'false' }} }">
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
                    <form method="GET" action="{{ route('admin.schedules.index') }}" x-show="open" x-transition style="display:none"
                          class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl shadow-xs p-4 mt-2">
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">餐廳名稱</label>
                                <input type="text" name="search" value="{{ $search ?? '' }}" placeholder="搜尋餐廳..."
                                       class="w-full border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3 py-1.5 text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">排程 ID</label>
                                <input type="number" name="schedule_id" value="{{ $filterById ?? '' }}" placeholder="輸入 ID..."
                                       class="w-full border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3 py-1.5 text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">狀態</label>
                                <select name="status" class="w-full border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3 py-1.5 text-sm">
                                    <option value="" {{ ($status ?? '') === '' ? 'selected' : '' }}>全部</option>
                                    <option value="active" {{ ($status ?? '') === 'active' ? 'selected' : '' }}>進行中</option>
                                    <option value="passed" {{ ($status ?? '') === 'passed' ? 'selected' : '' }}>已截止</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">訂餐日 從</label>
                                <input type="date" name="date_from" value="{{ $dateFrom ?? '' }}"
                                       class="w-full border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3 py-1.5 text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">訂餐日 至</label>
                                <input type="date" name="date_to" value="{{ $dateTo ?? '' }}"
                                       class="w-full border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3 py-1.5 text-sm">
                            </div>
                        </div>
                        <div class="flex gap-2 mt-3 pt-3 border-t border-gray-100 dark:border-gray-700">
                            <button type="submit" class="flex items-center gap-1.5 px-4 py-1.5 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-medium transition-colors duration-200">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                開始篩選
                            </button>
                            <a href="{{ route('admin.schedules.index') }}" class="flex items-center gap-1.5 px-4 py-1.5 bg-white dark:bg-gray-700 border border-gray-300 dark:border-gray-600 hover:bg-gray-50 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-300 rounded-xl text-xs font-medium transition-colors duration-200">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                重置篩選
                            </a>
                        </div>
                    </form>
                </div>

                @if($schedules->isEmpty())
                    <p class="text-gray-500 dark:text-gray-400">尚無排程記錄。</p>
                @else
                    <div class="flex justify-end items-center gap-2 mb-2">
                        <span class="text-xs text-gray-500 dark:text-gray-400">每頁顯示：</span>
                        <select onchange="changePerPage(this.value)" class="border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-2 py-1 text-xs">
                            <option value="10"  {{ (!($perPageAll??false)&&($perPage??10)==10)  ? 'selected' : '' }}>10 筆</option>
                            <option value="20"  {{ (!($perPageAll??false)&&($perPage??10)==20)  ? 'selected' : '' }}>20 筆</option>
                            <option value="50"  {{ (!($perPageAll??false)&&($perPage??10)==50)  ? 'selected' : '' }}>50 筆</option>
                            <option value="100" {{ (!($perPageAll??false)&&($perPage??10)==100) ? 'selected' : '' }}>100 筆</option>
                            <option value="all" {{ ($perPageAll??false) ? 'selected' : '' }}>全部顯示</option>
                        </select>
                    </div>
                    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm overflow-hidden">
                        <table class="w-full text-sm">
                            <thead class="bg-gray-50 dark:bg-gray-700 text-gray-500 dark:text-gray-400 text-xs uppercase">
                                <tr>
                                    <th class="px-4 py-3 text-left text-gray-500 dark:text-gray-400">ID</th>
                                    <th class="px-4 py-3 text-left">
                                        <a href="{{ request()->fullUrlWithQuery(['sort' => 'date', 'dir' => ($sort === 'date' && $dir === 'asc') ? 'desc' : 'asc', 'page' => 1]) }}"
                                           class="inline-flex items-center gap-1 hover:text-gray-700 dark:hover:text-gray-200 transition-colors">
                                            日期
                                            @if($sort === 'date')
                                                <svg class="w-3 h-3 transition-transform {{ $dir === 'desc' ? 'rotate-180' : '' }}" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd"/></svg>
                                            @else
                                                <svg class="w-3 h-3 opacity-30" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd"/></svg>
                                            @endif
                                        </a>
                                    </th>
                                    <th class="px-4 py-3 text-left">餐廳</th>
                                    <th class="px-4 py-3 text-left">
                                        <a href="{{ request()->fullUrlWithQuery(['sort' => 'start', 'dir' => ($sort === 'start' && $dir === 'asc') ? 'desc' : 'asc', 'page' => 1]) }}"
                                           class="inline-flex items-center gap-1 hover:text-gray-700 dark:hover:text-gray-200 transition-colors">
                                            時間
                                            @if($sort === 'start')
                                                <svg class="w-3 h-3 transition-transform {{ $dir === 'desc' ? 'rotate-180' : '' }}" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd"/></svg>
                                            @else
                                                <svg class="w-3 h-3 opacity-30" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd"/></svg>
                                            @endif
                                        </a>
                                    </th>
                                    <th class="px-4 py-3 text-center">訂單</th>
                                    <th class="px-4 py-3 text-left">操作</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                                @foreach($schedules as $schedule)
                                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                                        <td class="px-4 py-3 text-xs text-gray-400 dark:text-gray-500 whitespace-nowrap">#{{ $schedule->id }}</td>
                                        <td class="px-4 py-3 text-gray-900 dark:text-white whitespace-nowrap">{{ $schedule->date->format('Y/m/d') }}</td>
                                        <td class="px-4 py-3 text-gray-900 dark:text-white">
                                            {{ $schedule->restaurant->name }}
                                        </td>
                                        <td class="px-4 py-3 text-gray-600 dark:text-gray-400 whitespace-nowrap text-xs">{{ $schedule->orderStartDisplay() }} – {{ $schedule->orderDeadlineDisplay() }}</td>
                                        <td class="px-4 py-3 text-center">
                                            @if($schedule->orders->count() > 0)
                                                <span class="bg-green-100 dark:bg-green-900 text-green-700 dark:text-green-300 text-xs px-2 py-0.5 rounded-full">{{ $schedule->orders->count() }}</span>
                                            @else
                                                <span class="bg-gray-100 dark:bg-gray-700 text-gray-500 dark:text-gray-400 text-xs px-2 py-0.5 rounded-full">0</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3">
                                            <div class="flex items-center justify-center gap-2">
                                                {{-- 查看 --}}
                                                <a href="{{ route('admin.schedules.show', $schedule) }}"
                                                   title="查看"
                                                   class="inline-flex items-center justify-center w-9 h-9 rounded-xl border border-indigo-200 dark:border-indigo-700 text-indigo-600 dark:text-indigo-400 bg-indigo-50 dark:bg-indigo-900/20 hover:bg-indigo-100 dark:hover:bg-indigo-900/30 hover:border-indigo-300 dark:hover:border-indigo-600 hover:shadow-md hover:scale-105 transition-all duration-200 transform group">
                                                    <svg class="w-4 h-4 group-hover:scale-110 transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                                    </svg>
                                                </a>
                                                {{-- 刪除 / 已截止 --}}
                                                @if(!$schedule->isDeadlinePassed())
                                                    <form method="POST" action="{{ route('admin.schedules.destroy', $schedule) }}" onsubmit="return confirm(@js($schedule->orders->count() > 0 ? '此排程有 ' . $schedule->orders->count() . ' 筆訂單，刪除後將自動退款。確定刪除？' : '確定刪除此排程？'))" class="contents">
                                                        @csrf @method('DELETE')
                                                        <button type="submit"
                                                                title="刪除"
                                                                class="inline-flex items-center justify-center w-9 h-9 rounded-xl border border-red-200 dark:border-red-700 text-red-600 dark:text-red-400 bg-red-50 dark:bg-red-900/20 hover:bg-red-100 dark:hover:bg-red-900/30 hover:border-red-300 dark:hover:border-red-600 hover:shadow-md hover:scale-105 transition-all duration-200 transform group">
                                                            <svg class="w-4 h-4 group-hover:scale-110 transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                            </svg>
                                                        </button>
                                                    </form>
                                                @else
                                                    <span class="inline-flex items-center justify-center w-9 h-9 rounded-xl border border-gray-100 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-gray-300 dark:text-gray-600 cursor-default" title="已截止無法刪除">
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                        </svg>
                                                    </span>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if(!($perPageAll??false))
                        <div>{{ $schedules->links() }}</div>
                    @endif
                @endif
            </div>
        </div>
    </div>

@if($warn = session('closed_day_warning'))
{{-- 公休日確認 Modal --}}
<div x-data="{ show: true }" x-show="show"
     class="fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4"
     style="display:none">
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-2xl p-6 max-w-sm w-full">
        <div class="flex items-start gap-3 mb-4">
            <div class="shrink-0 w-10 h-10 bg-orange-100 dark:bg-orange-900/30 rounded-full flex items-center justify-center">
                <svg class="w-5 h-5 text-orange-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                </svg>
            </div>
            <div>
                <h3 class="font-semibold text-gray-900 dark:text-white">店家公休提醒</h3>
                <p class="text-sm text-gray-600 dark:text-gray-400 mt-1">
                    <span class="font-medium text-gray-900 dark:text-white">{{ $warn['restaurant_name'] }}</span>
                    在 {{ $warn['date'] }}（{{ $warn['day_name'] }}）為公休日。<br>
                    是否仍要繼續安排訂餐日程？
                </p>
            </div>
        </div>
        <div class="flex gap-3">
            <form method="POST" action="{{ route('admin.schedules.store') }}" class="flex-1">
                @csrf
                <input type="hidden" name="restaurant_id"       value="{{ old('restaurant_id') }}">
                <input type="hidden" name="date"                value="{{ old('date') }}">
                <input type="hidden" name="order_start"         value="{{ old('order_start') }}">
                <input type="hidden" name="order_start_date"    value="{{ old('order_start_date') }}">
                <input type="hidden" name="order_deadline"      value="{{ old('order_deadline') }}">
                <input type="hidden" name="order_deadline_date" value="{{ old('order_deadline_date') }}">
                <input type="hidden" name="force" value="1">
                <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white py-2 rounded-lg text-sm font-medium">繼續安排</button>
            </form>
            <button type="button" @click="show = false"
                    class="flex-1 bg-gray-100 dark:bg-gray-700 hover:bg-gray-200 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-300 py-2 rounded-lg text-sm font-medium">
                重新選擇
            </button>
        </div>
    </div>
</div>
@endif
</x-app-layout>

<script>
function changePerPage(val) {
    const url = new URL(window.location.href);
    url.searchParams.set('per_page', val);
    window.location.href = url.toString();
}
function syncStartTimeMin() {
    const sd = document.getElementById('order_start_date');
    const st = document.getElementById('order_start_time');
    if (!sd || !st) return;
    const today = new Date().toISOString().split('T')[0];
    if (!sd.value || sd.value === today) {
        const now = new Date();
        const min = String(now.getHours()).padStart(2,'0') + ':' + String(now.getMinutes()).padStart(2,'0');
        st.min = min;
        if (st.value && st.value < min) st.value = min;
    } else {
        st.min = '';
    }
}
document.addEventListener('DOMContentLoaded', syncStartTimeMin);

function restaurantPicker() {
    const restaurants = @json($restaurants->map(fn($r) => ['id' => $r->id, 'name' => $r->name, 'closed' => $r->closed_days ?? []])->values());
    return {
        restaurants,
        open: false,
        query: '',
        selectedId: null,
        selectedName: '',
        filtered() { return this.restaurants.filter(r => r.name.toLowerCase().includes(this.query.toLowerCase())); },
        select(r) { this.selectedId = r.id; this.selectedName = r.name; this.open = false; this.query = ''; },
        clear() { this.selectedId = null; this.selectedName = ''; }
    };
}
</script>