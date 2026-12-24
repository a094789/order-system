{{--
    可收合的篩選區，全站共用：打字、改選項或選日期後，清單立即更新，不用按「套用」；有條件時按鈕變藍並顯示「清除」
    $live：要跟著更新的區塊，用逗號分隔選擇器（如 "#list, #sort"），一定要包住清單和空狀態，而且每次都存在
    $reset：清除條件的網址；$active：目前是否有篩選條件；$open：一開始就展開；$cols：欄位排列（2／3／4）
    slot trailing：右側的每頁筆數、排序、匯出等
--}}
@props(['reset', 'live', 'active' => false, 'open' => false, 'cols' => 3])

@php
    $grid = [2 => 'sm:grid-cols-2', 3 => 'sm:grid-cols-3', 4 => 'sm:grid-cols-2 lg:grid-cols-4'][$cols] ?? 'sm:grid-cols-3';
@endphp

<div x-data="{ open: @js($open || $active), ...liveFilter(@js($live), @js((bool) $active)) }" {{ $attributes->class(['mb-4']) }}>
    <div class="flex flex-wrap items-center gap-3">
        <button type="button" @click="open = !open" :aria-expanded="open.toString()" :class="active && 'is-on'" class="ui-btn">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 6h18M7 12h10M10 18h4"/></svg>
            篩選
            <svg class="w-3.5 h-3.5 transition-transform" :class="open && 'rotate-180'" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
        </button>
        <a href="{{ $reset }}" x-show="active" @unless($active) x-cloak @endunless class="text-[14px] text-tint font-medium hover:underline">清除</a>
        @isset($trailing)
            <div class="ml-auto flex items-center gap-3">{{ $trailing }}</div>
        @endisset
    </div>

    <form method="GET" @input.debounce.250ms="refresh($event)" @change="refresh($event)" @range="refresh()" @compositionend="refresh()" @submit.prevent="refresh()"
          x-show="open" x-cloak x-transition.opacity class="ui-card-pad mt-3">
        <div class="grid grid-cols-1 {{ $grid }} gap-4">
            {{ $slot }}
        </div>
    </form>
</div>
