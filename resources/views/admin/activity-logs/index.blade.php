<x-app-layout title="操作紀錄">
    @php
        $hasFilters = !empty($search) || !empty($dateFrom) || !empty($dateTo) || !empty($action);
        $actions = ['create' => ['新增', 'is-go'], 'update' => ['修改', 'is-tint'], 'delete' => ['刪除', 'is-stop']];
        $weekDays = ['日', '一', '二', '三', '四', '五', '六'];
    @endphp
    <x-ui.page title="操作紀錄" :back="route('admin.dashboard')" back-label="後台" width="wide">
        <x-ui.filter :reset="route('admin.activity-logs.index')" :active="$hasFilters" :cols="4">
            <div>
                <label for="f-search" class="ui-label">關鍵字</label>
                <input id="f-search" type="search" name="search" value="{{ $search ?? '' }}" placeholder="姓名、帳號或描述" class="ui-input">
            </div>
            <div>
                <label for="f-from" class="ui-label">日期（起）</label>
                <input id="f-from" type="date" name="date_from" value="{{ $dateFrom ?? '' }}" class="ui-input">
            </div>
            <div>
                <label for="f-to" class="ui-label">日期（訖）</label>
                <input id="f-to" type="date" name="date_to" value="{{ $dateTo ?? '' }}" class="ui-input">
            </div>
            <div>
                <label for="f-action" class="ui-label">操作類型</label>
                <select id="f-action" name="action" class="ui-input">
                    <option value="" @selected(($action ?? '') === '')>全部類型</option>
                    @foreach($actions as $value => [$label])
                        <option value="{{ $value }}" @selected(($action ?? '') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            @unless($logs->isEmpty())
                <x-slot:trailing>
                    <x-ui.per-page :per-page="$perPage ?? 20" :all="$perPageAll ?? false" :options="[20, 50, 100]" />
                </x-slot:trailing>
            @endunless
        </x-ui.filter>

        @if($logs->isEmpty())
            <x-ui.empty>{{ $hasFilters ? '找不到符合條件的紀錄。' : '還沒有操作紀錄。' }}</x-ui.empty>
        @else
            {{-- 依日期分組，最新在上 --}}
            @foreach($logs->groupBy(fn ($log) => $log->created_at->toDateString()) as $day => $dayLogs)
                @php $date = $dayLogs->first()->created_at; @endphp
                <h2 class="ui-section num">{{ $date->isToday() ? '今天・' : ($date->isYesterday() ? '昨天・' : '') }}{{ $date->format('Y年n月j日') }}（{{ $weekDays[$date->dayOfWeek] }}）</h2>
                <div class="ui-card mb-6">
                    @foreach($dayLogs as $log)
                        @php [$label, $tone] = $actions[$log->action] ?? ['刪除', 'is-stop']; @endphp
                        <div class="ui-row flex items-start gap-3">
                            <span class="ui-badge {{ $tone }} mt-0.5">{{ $label }}</span>
                            <div class="flex-1 min-w-0">
                                <p class="text-[15px] text-ink break-words">{{ $log->description }}</p>
                                <p class="mt-0.5 text-[13px] text-ink-2 truncate">
                                    {{ $log->user_name ?? '（已刪除）' }}@if($log->user_email)<span class="text-ink-3">・{{ $log->user_email }}</span>@endif
                                </p>
                            </div>
                            <div class="text-right shrink-0">
                                <p class="text-[13px] text-ink-2 num">{{ $log->created_at->format('H:i:s') }}</p>
                                <p class="hidden sm:block text-[12px] text-ink-3 num">{{ $log->ip_address ?? '—' }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endforeach
            @if(!($perPageAll ?? false))
                <div class="mt-5">{{ $logs->links() }}</div>
            @endif
        @endif
    </x-ui.page>
</x-app-layout>
