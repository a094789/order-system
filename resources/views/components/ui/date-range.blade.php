{{--
    日期欄位：按下後開月曆（Vanilla Calendar Pro，行為在 resources/js/app.js 的 dateRange()）。
    預設選一段範圍（點兩下選起訖，只點一天就完成＝只看那一天）；加 single 只選一天。

    用法：<x-ui.date-range id="f-date" from="date_from" to="date_to" :start="$dateFrom" :end="$dateTo" />
          <x-ui.date-range id="d" single from="date" :start="$date" x-model="meal" x-effect="max = deadline" />
      from／to   表單欄位名稱；不給就不產生欄位，改聽 @range="$event.detail.from／to"（Y-m-d，沒選是空字串）
      single     只選一天（用 from、start），選了就關
      clearable  single 時也能清除（留空）；範圍一律可以清除
      min／max   可選的最早、最晚日期（Y-m-d）；要跟著別的欄位變動時用 x-effect 改 min、max
      x-model    綁定開始日期（single 就是那一天）
      button     按鈕樣式，預設 ui-input
--}}
@props(['from' => null, 'to' => null, 'start' => '', 'end' => '', 'single' => false, 'clearable' => false, 'min' => null, 'max' => null, 'button' => 'ui-input', 'placeholder' => '不限日期', 'id' => null])

<div x-data="dateRange(@js(['from' => (string) $start, 'to' => (string) $end, 'single' => (bool) $single, 'min' => $min, 'max' => $max, 'placeholder' => $placeholder]))"
     x-modelable="from" @keydown.escape.stop="close(true)" {{ $attributes->merge(['class' => 'relative']) }}>
    <button type="button" x-ref="btn" @if($id) id="{{ $id }}" @endif @click="toggle()" aria-haspopup="dialog" :aria-expanded="isOpen.toString()"
            :class="from && @js($button !== 'ui-input') && 'is-on'"
            class="{{ $button }} {{ $button === 'ui-input' ? 'w-full flex items-center justify-between gap-2 text-left' : '' }}">
        <span class="truncate num" :class="!from && @js($button === 'ui-input') && 'text-ink-3'" x-text="label()">{{ $placeholder }}</span>
        <svg class="w-4 h-4 shrink-0 opacity-70" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
    </button>
    @if($from)<input type="hidden" name="{{ $from }}" value="{{ $start }}" :value="from">@endif
    @if($to)<input type="hidden" name="{{ $to }}" value="{{ $end }}" :value="to">@endif
    <template x-teleport="body">
        <div x-ref="pop" x-show="isOpen" x-cloak role="dialog" aria-label="選擇日期" :style="pos"
             @click.outside="if (! $refs.btn.contains($event.target)) close()" @keydown.escape.stop="close(true)"
             class="fixed z-50 p-3 bg-cell rounded-[12px] ring-1 ring-hairline shadow-[0_12px_32px_rgb(0_0_0/0.2)] {{ $single ? 'w-[304px]' : 'w-[304px] md:w-[600px]' }} max-w-[calc(100vw-16px)]">
            <div x-ref="cal"></div>
            @if(! $single || $clearable)
                <div class="flex items-center gap-2 mt-2 pt-2.5 border-t border-hairline">
                    <span class="flex-1 min-w-0 text-[13px] leading-snug text-ink-2" x-text="hint"></span>
                    <button type="button" class="ui-btn ui-btn-sm" @click="clear()">清除</button>
                    @unless($single)<button type="button" class="ui-btn ui-btn-sm ui-btn-primary" @click="close(true)">完成</button>@endunless
                </div>
            @endif
        </div>
    </template>
</div>
