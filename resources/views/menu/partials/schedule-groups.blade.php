{{--
    排程清單（依日期分組的 清單）。首頁、往後載入、已截止排程共用。
    $schedules：以日期分組；$myOrders：排程 id => 我點了什麼（可省略）
--}}
@php
    $weekDays = ['日', '一', '二', '三', '四', '五', '六'];
    $myOrders ??= collect();
@endphp
@foreach($schedules as $dateStr => $group)
    @php
        $date = \Carbon\Carbon::parse($dateStr);
        $dayLabel = ($date->isToday() ? '今天・' : ($date->isTomorrow() ? '明天・' : ($date->isYesterday() ? '昨天・' : '')))
            .$date->month.'月'.$date->day.'日（'.$weekDays[$date->dayOfWeek].'）';
        $rows = $group->map(fn ($s) => [
            's' => $s,
            'status' => $s->isOrderable() ? 'orderable' : ($s->isDeadlinePassed() ? 'passed' : 'preview'),
        ]);
    @endphp
    <section data-date-group
             data-date="{{ $dateStr }}"
             data-statuses="{{ $rows->pluck('status')->toJson() }}"
             x-show="showDate('{{ $dateStr }}', {{ $rows->pluck('status')->toJson() }})"
             class="mt-6 first:mt-0">
        <h2 class="mb-2 text-[13px] font-medium text-ink-2">{{ $dayLabel }}</h2>
        <div class="ui-card overflow-hidden">
            @foreach($rows as ['s' => $schedule, 'status' => $status])
                @php($mine = $myOrders->get($schedule->id))
                <a href="{{ route('menu.show', $schedule) }}"
                   x-show="showCard('{{ $status }}', '{{ $dateStr }}')"
                   class="group flex items-center gap-3 pl-4 transition-colors hover:bg-fill/60 active:bg-fill {{ $status === 'passed' ? 'opacity-55' : '' }}">
                    @if($schedule->restaurant->image_path)
                        <img src="{{ Storage::url($schedule->restaurant->image_path) }}" alt="" loading="lazy"
                             class="w-14 h-14 rounded-[10px] object-cover shrink-0 bg-fill">
                    @else
                        <span class="w-14 h-14 rounded-[10px] shrink-0 flex items-center justify-center text-tint text-lg font-semibold bg-tint-soft"
                              aria-hidden="true">{{ mb_substr($schedule->restaurant->name, 0, 1) }}</span>
                    @endif

                    <div class="flex-1 min-w-0 flex items-center gap-2 py-3 pr-3 border-t border-hairline group-first:border-t-0">
                        <div class="flex-1 min-w-0">
                            <p class="flex items-center gap-2 text-[15px] leading-snug font-semibold text-ink"><span class="truncate">{{ $schedule->restaurant->name }}</span>@if($schedule->pay_separately)<span class="ui-badge is-warn shrink-0">另外支付</span>@endif</p>
                            <p class="text-[13px] leading-snug mt-0.5 text-ink-2 num">
                                @if($status === 'orderable')
                                    <span x-data="countdown('{{ $schedule->orderDeadlineAt()->toIso8601String() }}', { time: '{{ $schedule->orderDeadlineAt()->format('H:i') }}', reload: true })"
                                          :class="urgent ? 'text-warn font-medium' : 'text-go font-medium'">
                                        <span aria-hidden="true">●</span> <span x-text="text">訂餐中・{{ $schedule->orderDeadlineAt()->format('H:i') }} 截止</span>
                                    </span>
                                @elseif($status === 'passed')
                                    已截止・{{ $schedule->orderDeadlineDisplay() }}
                                @elseif($schedule->orderStartAt()->isToday())
                                    {{ $schedule->orderStartAt()->format('H:i') }} 開放訂餐・{{ $schedule->orderDeadlineAt()->format('H:i') }} 截止
                                @else
                                    預告・{{ $schedule->orderStartDisplay() }} 開放
                                @endif
                            </p>
                            @if($mine)
                                <p class="text-[13px] leading-snug mt-0.5 text-ink-2 truncate">
                                    <span class="text-tint font-medium">已點</span>　{{ $mine }}
                                </p>
                            @endif
                        </div>
                        <svg class="w-4 h-4 shrink-0 text-ink-3" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                    </div>
                </a>
            @endforeach
        </div>
    </section>
@endforeach
