@php $weekDays = ['日','一','二','三','四','五','六']; @endphp
@foreach($schedules as $dateStr => $group)
    @php
        $date = \Carbon\Carbon::parse($dateStr);
        $isToday = $date->isToday();
        $dayLabel = $date->format('m/d') . '（' . $weekDays[$date->dayOfWeek] . '）';
        $statuses = [];
        foreach ($group as $s) {
            if ($s->isOrderable()) $statuses[] = 'orderable';
            elseif ($s->isDeadlinePassed()) $statuses[] = 'passed';
            else $statuses[] = 'preview';
        }
    @endphp
    <div data-date-group
         data-date="{{ $dateStr }}"
         data-statuses="{{ json_encode($statuses) }}"
         x-show="showDate('{{ $dateStr }}', {{ json_encode($statuses) }})">
        <h2 class="text-sm font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide mt-4 mb-3 flex items-center gap-2">
            {{ $dayLabel }}
            @if($isToday)
                <span class="bg-blue-100 dark:bg-blue-900 text-blue-700 dark:text-blue-300 text-xs px-2 py-0.5 rounded-full">今天</span>
            @endif
        </h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach($group as $schedule)
                @php
                    if ($schedule->isOrderable()) $statusKey = 'orderable';
                    elseif ($schedule->isDeadlinePassed()) $statusKey = 'passed';
                    else $statusKey = 'preview';
                @endphp
                <div x-show="showCard('{{ $statusKey }}', '{{ $dateStr }}')"
                     class="relative rounded-xl shadow overflow-hidden cursor-pointer {{ $statusKey === 'passed' ? 'opacity-60' : '' }} bg-white dark:bg-gray-700 hover:bg-gray-50 dark:hover:bg-gray-600 hover:shadow-lg hover:-translate-y-0.5 transition-all duration-150"
                     onclick="window.location='{{ route('menu.show', $schedule) }}'">
                    @if($schedule->restaurant->image_path)
                        <div class="h-32 overflow-hidden relative">
                            <img src="{{ Storage::url($schedule->restaurant->image_path) }}" class="w-full h-full object-cover">
                            <div class="absolute inset-0 bg-gradient-to-t from-black/60 to-transparent"></div>
                        </div>
                    @else
                        <div class="h-32 bg-gradient-to-br from-gray-100 to-gray-200 dark:from-gray-700 dark:to-gray-600 flex items-center justify-center">
                            <svg class="w-12 h-12 text-gray-400 dark:text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                        </div>
                    @endif
                    <div class="absolute top-2 right-2">
                        @if($statusKey === 'orderable')
                            <span class="bg-green-500 text-white text-xs px-2 py-0.5 rounded-full font-medium">訂餐中</span>
                        @elseif($statusKey === 'passed')
                            <span class="bg-gray-500 text-white text-xs px-2 py-0.5 rounded-full font-medium">已截止</span>
                        @else
                            @if($isToday)
                                <span class="bg-blue-500 text-white text-xs px-2 py-0.5 rounded-full font-medium">{{ $schedule->orderStartDisplay() }} 開始</span>
                            @else
                                <span class="bg-blue-500 text-white text-xs px-2 py-0.5 rounded-full font-medium">預告</span>
                            @endif
                        @endif
                    </div>
                    <div class="p-3">
                        <h3 class="font-semibold text-gray-900 dark:text-white">{{ $schedule->restaurant->name }}</h3>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">{{ $schedule->orderStartDisplay() }} – {{ $schedule->orderDeadlineDisplay() }}</p>
                        <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">
                            @if($statusKey === 'orderable') 點此訂餐
                            @elseif($statusKey === 'passed') 已截止
                            @else 點此預覽菜單
                            @endif
                        </p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@endforeach