{{--
    統一的下拉選單：外觀與「選擇餐廳」相同（浮出的圓角清單、勾選記號、選項多時可搜尋）。
    底下保留一個隱藏的原生 <select>，表單送出、x-model、onchange、@change、required 都照常運作。

    用法：<x-ui.select name="status" id="f-status"> <option value="">全部</option> ... </x-ui.select>
      id          放在按鈕上，<label for> 點了會打開選單
      prompt      空值選項當提示字（灰色、不列在清單裡），例如飲料的「甜度」
      searchable  強制顯示搜尋框；預設選項超過 8 個時自動顯示
      button      按鈕的樣式，預設 ui-input；小型用 select-ios 等
      class       外層寬度等
--}}
@props(['prompt' => false, 'searchable' => null, 'button' => 'ui-input', 'id' => null, 'searchPlaceholder' => '搜尋'])

<div x-data="uiSelect({ prompt: @js((bool) $prompt), searchable: @js($searchable) })" {{ $attributes->only('class')->merge(['class' => 'relative']) }}
     @keydown.escape.stop="_close(true)">
    <button type="button" x-ref="btn" @if($id) id="{{ $id }}" @endif
            @if($attributes->has('aria-label')) aria-label="{{ $attributes->get('aria-label') }}" @endif
            aria-haspopup="listbox" :aria-expanded="_open.toString()"
            @click="_toggle()" @keydown.down.prevent="_openAt(1)" @keydown.up.prevent="_openAt(-1)"
            class="{{ $button }} !bg-none w-full flex items-center justify-between gap-2 text-left">
        <span class="truncate" :class="_isPrompt() && 'text-ink-3'" x-text="_label()">&nbsp;</span>
        <svg class="w-4 h-4 text-ink-3 shrink-0 transition-transform" :class="_open && 'rotate-180'" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
    </button>
    <select x-ref="native" {{ $attributes->except(['class', 'aria-label']) }} tabindex="-1" aria-hidden="true"
            class="absolute inset-0 w-full h-full opacity-0 pointer-events-none">{{ $slot }}</select>
    <template x-teleport="body">
        <div x-show="_open" x-cloak x-transition.opacity.duration.120ms @click.outside="if (! $refs.btn.contains($event.target)) _close()"
             @keydown.escape.stop="_close(true)" @keydown.down.prevent="_move(1)" @keydown.up.prevent="_move(-1)" @keydown.enter.prevent="_pickHi()"
             :style="_pos" class="fixed z-50 bg-cell rounded-[10px] ring-1 ring-hairline shadow-[0_12px_32px_rgb(0_0_0/0.2)] overflow-hidden">
            <div x-show="_search" class="p-2 border-b border-hairline">
                <input type="search" x-ref="q" x-model="_q" @input="_hi = 0" placeholder="{{ $searchPlaceholder }}" class="ui-input !py-1.5" aria-label="搜尋選項">
            </div>
            <ul x-ref="list" role="listbox" class="max-h-64 overflow-y-auto overscroll-contain p-[5px]" tabindex="-1">
                <template x-for="(o, i) in _list()" :key="o.v">
                    <li role="option" :aria-selected="(o.v === _val).toString()">
                        <button type="button" @click="_pick(o.v)" @mouseenter="_hi = i" :disabled="o.d"
                                :class="[i === _hi && 'bg-fill', o.v === _val && 'text-tint font-medium']"
                                class="w-full flex items-center justify-between gap-3 px-[9px] py-[7px] rounded-[6px] text-[14px] text-ink text-left disabled:text-ink-3">
                            <span class="min-w-0 break-words" x-text="o.t"></span>
                            <svg x-show="o.v === _val" class="w-4 h-4 text-tint shrink-0" fill="none" stroke="currentColor" stroke-width="2.6" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        </button>
                    </li>
                </template>
                <li x-show="_list().length === 0" class="px-3 py-2 text-[14px] text-ink-3">沒有符合的選項</li>
            </ul>
        </div>
    </template>
</div>
