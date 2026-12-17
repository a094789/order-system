{{--
    可收合的篩選區：按「篩選」展開，套用後以 GET 送出；有條件時按鈕變藍並顯示「清除」
    $reset：清除條件的網址；$active：目前是否有篩選條件；$cols：欄位排列（2／3／4）
--}}
@props(['reset', 'active' => false, 'cols' => 3])

@php
    $grid = [2 => 'sm:grid-cols-2', 3 => 'sm:grid-cols-3', 4 => 'sm:grid-cols-2 lg:grid-cols-4'][$cols] ?? 'sm:grid-cols-3';
@endphp

<div x-data="{ open: {{ $active ? 'true' : 'false' }} }" {{ $attributes->class(['mb-4']) }}>
    <div class="flex items-center gap-3 px-1">
        <button type="button" @click="open = !open" :aria-expanded="open.toString()"
                @class(['inline-flex items-center gap-1.5 h-8 px-3.5 rounded-full text-[15px] font-medium transition-colors',
                        'bg-tint-soft text-tint' => $active, 'bg-fill text-ink' => ! $active])>
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 6h18M7 12h10M10 18h4"/></svg>
            篩選
            <svg class="w-3.5 h-3.5 transition-transform" :class="open && 'rotate-180'" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
        </button>
        @if($active)
            <a href="{{ $reset }}" class="text-[15px] text-tint hover:opacity-70">清除</a>
        @endif
        @isset($trailing)
            <div class="ml-auto">{{ $trailing }}</div>
        @endisset
    </div>

    <form method="GET" x-show="open" x-cloak x-transition.opacity class="ui-card-pad mt-3">
        @foreach(request()->only(['per_page']) as $k => $v)
            <input type="hidden" name="{{ $k }}" value="{{ $v }}">
        @endforeach
        <div class="grid grid-cols-1 {{ $grid }} gap-4">
            {{ $slot }}
        </div>
        <div class="flex justify-end gap-2 mt-4">
            <button type="submit" class="ui-btn ui-btn-primary">套用</button>
        </div>
    </form>
</div>
