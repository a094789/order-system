{{-- 搜尋框：左邊放大鏡，其餘屬性（name、x-model、placeholder…）放到 input 上；class 是外層的寬度與位置 --}}
<div {{ $attributes->only('class')->merge(['class' => 'relative']) }}>
    <svg class="absolute left-2.5 top-1/2 -translate-y-1/2 w-4 h-4 text-ink-3 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"/></svg>
    <input type="search" autocomplete="off" {{ $attributes->except('class')->merge(['class' => 'ui-input !pl-9']) }}>
</div>
