{{--
    結帳區：已點明細、備註、餘額與合計、送出按鈕；另有一條黏在畫面底部的合計列，
    點了東西且結帳區不在畫面上時出現，按下捲到結帳區。
    必須直接放在 x-data="orderForm(...)" 裡、菜單之後：合計列要靠這個容器的範圍才能在整份菜單上黏住底部。
    $action：表單網址；$method：PATCH 等（可省略）；$submit：按鈕文字；$note：備註預設值
    $info（slot，可省略）：合計上方的補充資訊
    $heading／$balance／$balanceLabel：代訂時改顯示對象的名稱與餘額（預設為登入者）
    $noteMax：備註字數上限（代訂 500，用戶自己訂 20）
    $paySeparately：訂單為「另外支付」時不顯示餘額，改提醒要另外付款
--}}
@props(['action', 'method' => null, 'submit' => '確認訂餐', 'note' => '', 'heading' => '你的訂單', 'balance' => null, 'balanceLabel' => '錢包餘額', 'paySeparately' => false, 'noteMax' => 20])

{{-- 底部合計列；顯示時通知「回到頂端」按鈕讓位 --}}
<div x-show="count() > 0 && !formSeen" x-cloak x-transition.opacity
     x-effect="$dispatch('cart-bar', count() > 0 && !formSeen)"
     class="sticky z-20 mt-4" style="bottom: calc(var(--tabbar-h) + 0.75rem)">
    <div class="glass rounded-[12px] border border-hairline shadow-[0_12px_32px_rgb(0_0_0/0.2)] flex items-center gap-3 pl-4 pr-2 py-2">
        <div class="flex-1 min-w-0">
            <p class="text-[13px] text-ink-2 num" x-text="`已選 ${count()} 份`"></p>
            <p class="text-[15px] font-semibold text-ink num" x-text="`$${total().toLocaleString()}`"></p>
        </div>
        <button type="button" @click="$refs.checkout.scrollIntoView({ behavior: 'smooth', block: 'start' })"
                class="ui-btn ui-btn-primary !h-10">檢視訂單</button>
    </div>
</div>

<form method="POST" action="{{ $action }}" @submit="submitting = true" x-ref="checkout"
      x-intersect:enter="formSeen = true" x-intersect:leave="formSeen = false"
      class="mt-8 scroll-mt-[74px]">
    @csrf
    @if($method) @method($method) @endif
    {{ $hidden ?? '' }}
    <x-order.hidden-lines />

    <h2 class="ui-section">{{ $heading }}</h2>
    <div class="ui-card overflow-hidden">
        <p x-show="count() === 0" class="px-4 py-6 text-center text-[14px] text-ink-2">還沒有選任何品項</p>
        <ul x-show="count() > 0" x-cloak class="divide-y divide-hairline">
            <template x-for="line in activeLines()" :key="line.key">
                <li class="flex items-start gap-3 px-4 py-3">
                    <span class="text-[14px] text-ink-2 num w-7 shrink-0" x-text="line.qty + '×'"></span>
                    <div class="flex-1 min-w-0">
                        <p class="text-[14px] text-ink" x-text="itemName(line.id)"></p>
                        <p x-show="line.sugar || line.ice || line.toppings.length" class="text-[13px] text-ink-2" x-text="lineLabel(line)"></p>
                    </div>
                    <span class="text-[14px] text-ink num" x-text="'$' + Math.round(line.qty * linePrice(line)).toLocaleString()"></span>
                </li>
            </template>
        </ul>
        <div x-data="{ noteLeft: {{ $noteMax }} - @js($note).length }" class="border-t border-hairline px-4 py-2.5 flex items-center gap-3">
            <label for="order-note" class="text-[14px] text-ink shrink-0">備註</label>
            <input id="order-note" type="text" name="note" value="{{ $note }}" placeholder="特殊需求（選填）" maxlength="{{ $noteMax }}"
                   x-on:input="noteLeft = {{ $noteMax }} - $el.value.length"
                   class="flex-1 min-w-0 border-0 bg-transparent p-0 text-[16px] lg:text-[14px] text-ink placeholder:text-ink-3 text-right focus:ring-0">
            <span class="text-[13px] num shrink-0 min-w-6 text-right" :class="noteLeft <= 5 ? 'text-stop' : 'text-ink-3'" x-text="noteLeft"></span>
        </div>
    </div>

    <div class="mt-3 px-4 space-y-1 text-[14px]">
        {{ $info ?? '' }}
        @if($paySeparately)
            <div class="flex justify-between text-ink-2"><span>付款方式</span><span class="font-medium text-warn">另外支付，不從錢包扣款</span></div>
        @else
        <div class="flex justify-between text-ink-2"><span>{{ $balanceLabel }}</span><span class="num">${{ number_format($balance ?? auth()->user()->balance, 0) }}</span></div>
        @endif
        <div class="flex justify-between items-baseline pt-1"><span class="text-[15px] font-semibold text-ink">合計</span><span class="text-[18px] font-semibold text-ink num" x-text="'$' + total().toLocaleString()"></span></div>
    </div>

    <button type="submit" :disabled="total() === 0 || submitting"
            class="ui-btn ui-btn-primary ui-btn-lg mt-4 w-full">
        <span x-show="!submitting">{{ $submit }}</span><span x-show="submitting" x-cloak>送出中…</span>
    </button>
</form>
