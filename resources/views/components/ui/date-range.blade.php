{{--
    日期篩選：按下後在同一個月曆點兩下選好起訖（flatpickr，行為在 resources/js/app.js 的 dateRange()）。
    只點一天就完成＝只看那一天。

    用法：<x-ui.date-range id="f-date" from="date_from" to="date_to" :start="$dateFrom" :end="$dateTo" />
      from／to  表單欄位名稱；不給就不產生欄位，改聽 @range="$event.detail.from／to"（Y-m-d，沒選是空字串）
      single    只選一天（用 from、start）
      max       最晚可選的日期（Y-m-d）
      button    按鈕樣式，預設 ui-input
--}}
@props(['from' => null, 'to' => null, 'start' => '', 'end' => '', 'single' => false, 'max' => null, 'button' => 'ui-input', 'placeholder' => '不限日期', 'id' => null])

<div x-data="dateRange(@js(['from' => (string) $start, 'to' => (string) $end, 'single' => (bool) $single, 'max' => $max, 'placeholder' => $placeholder]))"
     {{ $attributes->merge(['class' => 'relative']) }}>
    <button type="button" x-ref="btn" @if($id) id="{{ $id }}" @endif @click="toggle()" aria-haspopup="dialog" :aria-expanded="isOpen.toString()"
            :class="from && @js($button !== 'ui-input') && 'is-on'"
            class="{{ $button }} {{ $button === 'ui-input' ? 'w-full flex items-center justify-between gap-2 text-left' : '' }}">
        <span class="truncate num" :class="!from && @js($button === 'ui-input') && 'text-ink-3'" x-text="label()">{{ $placeholder }}</span>
        <svg class="w-4 h-4 shrink-0 opacity-70" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
    </button>
    {{-- flatpickr 需要一個 input 當錨點，值不送出 --}}
    <input x-ref="anchor" type="text" tabindex="-1" aria-hidden="true" class="absolute inset-0 w-full h-full opacity-0 pointer-events-none">
    @if($from)<input type="hidden" name="{{ $from }}" value="{{ $start }}" :value="from">@endif
    @if($to)<input type="hidden" name="{{ $to }}" value="{{ $end }}" :value="to">@endif
</div>
