{{--
    點餐商品清單（兩欄、可模糊搜尋）：餐點用數量加減；點飲料卡片展開甜度冰塊，選好後加入。
    必須放在 x-data="orderForm(...)" 裡面使用（見 <x-order.script />）。
--}}
@props(['menuItems', 'orderable' => true])

{{-- 搜尋框：字序比對（珍奶 → 珍珠奶茶）＋容許錯一個字，結果依相關程度排序 --}}
<div class="sticky top-0 z-10 -mx-1 px-1 pt-2 pb-3 bg-canvas">
    <div class="relative">
        <svg class="absolute left-2.5 top-1/2 -translate-y-1/2 w-[18px] h-[18px] text-ink-2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 10.5a6.5 6.5 0 11-13 0 6.5 6.5 0 0113 0z"/></svg>
        <input type="search" x-model="q" placeholder="搜尋品項（例：珍奶、去冰）" aria-label="搜尋品項" autocomplete="off"
               @input="if (!$event.isComposing) runSearch()" @compositionend="runSearch()" @keydown.escape="clearSearch()"
               class="w-full h-10 border-0 rounded-[10px] bg-fill text-ink placeholder:text-ink-2 pl-9 pr-9 text-[16px] focus:ring-2 focus:ring-tint [&::-webkit-search-cancel-button]:hidden">
        <button type="button" x-show="q" x-cloak @click="clearSearch()" aria-label="清除搜尋"
                class="absolute right-2 top-1/2 -translate-y-1/2 w-5 h-5 rounded-full bg-ink-3 text-cell text-[11px] font-bold flex items-center justify-center">✕</button>
    </div>
    <p x-show="searching" x-cloak class="text-[13px] text-ink-2 mt-2 px-1" x-text="resultCount ? `找到 ${resultCount} 個品項` : ''"></p>
</div>

<p x-show="searching && resultCount === 0" x-cloak class="text-center text-[15px] text-ink-2 py-12">找不到符合的品項</p>

@php
    $toppings = $menuItems->filter->isTopping();
    // 只有同時賣餐點和飲料的餐廳，才需要標出哪些是飲料
    $mixed = $menuItems->contains->isDrink() && $menuItems->contains(fn ($i) => ! $i->isDrink() && ! $i->isTopping());
    $stepBtn = 'w-9 h-8 flex items-center justify-center text-ink text-xl leading-none disabled:text-ink-3';
@endphp
<div class="grid grid-cols-1 md:grid-cols-2 gap-2 items-start">
    @foreach($menuItems->reject->isTopping()->groupBy('category') as $category => $items)
        @if($category)
            <h3 x-show="!searching" class="md:col-span-2 px-4 pt-5 pb-0.5 first:pt-1 text-[13px] text-ink-2">{{ $category }}</h3>
        @endif
        @foreach($items as $item)
            @php($interactive = $orderable && $item->isDrink())
            <div class="bg-cell rounded-[14px] px-4 py-3 transition-shadow"
                 x-show="shown({{ $item->id }})" :style="searching ? { order: rankOf({{ $item->id }}) } : {}"
                 @if($interactive) :class="open[{{ $item->id }}] && 'ring-2 ring-tint'" @endif>
                @if($interactive)
                    <button type="button" @click="toggleDrink({{ $item->id }})"
                            :aria-expanded="open[{{ $item->id }}].toString()"
                            class="w-full flex items-center gap-3 text-left cursor-pointer rounded-[10px] -mx-2 -my-1.5 px-2 py-1.5 hover:bg-fill/50 active:bg-fill" style="width: calc(100% + 1rem)">
                @else
                    <div class="flex items-center gap-3">
                @endif
                    @if($item->image_path)
                        <img src="{{ Storage::url($item->image_path) }}" alt="" loading="lazy" class="w-14 h-14 rounded-[10px] object-cover shrink-0">
                    @endif
                    <div class="flex-1 min-w-0">
                        <h4 class="text-[16px] leading-snug text-ink">
                            <span x-html="hl({{ $item->id }})">{{ $item->name }}</span>
                            @if($mixed && $item->isDrink())
                                <span class="ml-1 align-middle text-[11px] font-medium text-ink-2 bg-fill px-1.5 py-0.5 rounded-[5px]">飲料</span>
                            @endif
                        </h4>
                        @if($item->description)
                            <p class="text-[13px] text-ink-2 mt-0.5 truncate">{{ $item->description }}</p>
                        @endif
                        @if(! $item->isDrink())
                            <p class="text-[15px] text-ink mt-0.5 num">${{ number_format($item->price, 0) }}</p>
                        @endif
                    </div>

                    @if($item->isDrink())
                        <span class="shrink-0 text-[15px] text-ink num">${{ number_format($item->price, 0) }}</span>
                    @elseif(! $orderable)
                        <span class="shrink-0 text-ink-3 text-sm">—</span>
                    @else
                        {{-- 還沒點：一顆加入鈕；點了之後變成 iOS 風格的步進器 --}}
                        <button type="button" x-show="!foodQty({{ $item->id }})" @click="incFood({{ $item->id }}, 1)" aria-label="加入 {{ $item->name }}"
                                class="shrink-0 w-8 h-8 rounded-full bg-tint-soft text-tint flex items-center justify-center hover:bg-tint-fill hover:text-white transition-colors">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.6" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M12 5v14M5 12h14"/></svg>
                        </button>
                        <div x-show="foodQty({{ $item->id }})" x-cloak class="shrink-0 flex items-center bg-fill rounded-[9px]">
                            <button type="button" @click="incFood({{ $item->id }}, -1)" aria-label="減少" class="{{ $stepBtn }}">−</button>
                            <input type="number" min="0" max="999" inputmode="numeric" aria-label="{{ $item->name }} 數量"
                                   :value="foodQty({{ $item->id }})"
                                   @change="setFood({{ $item->id }}, $el.value); $el.value = foodQty({{ $item->id }})"
                                   class="qty-input w-9 h-8 p-0 text-center border-0 border-x border-hairline bg-transparent text-ink text-[15px] font-medium num focus:ring-0">
                            <button type="button" @click="incFood({{ $item->id }}, 1)" aria-label="增加" class="{{ $stepBtn }}">+</button>
                        </div>
                    @endif
                @if($interactive)
                    </button>
                @else
                    </div>
                @endif

                @if($interactive)
                        <div x-show="open[{{ $item->id }}]" x-cloak x-transition.opacity>
                        <div class="mt-3 flex flex-wrap items-center gap-2">
                            @foreach([['sugar', '甜度', $item->isSugarFixed(), $item->sugarLevels(), \App\Models\MenuItem::FIXED_SUGAR], ['ice', '冰塊', $item->isIceFixed(), $item->iceLevels(), \App\Models\MenuItem::FIXED_ICE]] as [$field, $label, $fixed, $levels, $fixedLabel])
                                @if($fixed)
                                    <span class="flex-1 min-w-24 text-center rounded-[10px] bg-fill text-ink-2 text-[15px] px-2 py-2" title="店家固定，無法調整">{{ $fixedLabel }}</span>
                                @else
                                    <x-ui.select x-model="sel[{{ $item->id }}].{{ $field }}" x-on:change="err[{{ $item->id }}] = false" aria-label="{{ $label }}"
                                                 prompt button="select-ios !pr-2 text-[15px]" class="flex-1 min-w-24">
                                        <option value="">{{ $label }}</option>
                                        @foreach($levels as $level)
                                            <option value="{{ $level }}">{{ $level }}</option>
                                        @endforeach
                                    </x-ui.select>
                                @endif
                            @endforeach
                            <button type="button" @click="addDrink({{ $item->id }})"
                                    class="shrink-0 bg-tint-fill hover:opacity-90 text-white text-[15px] font-semibold px-4 py-2 rounded-[10px]">加入</button>
                        </div>
                        @if($toppings->isNotEmpty())
                            <div class="mt-2 flex flex-wrap items-center gap-1.5">
                                <span class="text-[13px] text-ink-2 mr-1">加料</span>
                                @foreach($toppings as $topping)
                                    <button type="button" @click="toggleTopping({{ $item->id }}, {{ $topping->id }})"
                                            :aria-pressed="hasTopping({{ $item->id }}, {{ $topping->id }}).toString()"
                                            :class="hasTopping({{ $item->id }}, {{ $topping->id }}) ? 'bg-tint-soft text-tint ring-1 ring-tint' : 'bg-fill text-ink'"
                                            class="text-[13px] rounded-full px-3 py-1 num transition-colors">{{ $topping->name }} +{{ number_format($topping->price, 0) }}</button>
                                @endforeach
                            </div>
                        @endif
                        <p x-show="err[{{ $item->id }}]" x-cloak class="text-[13px] text-stop mt-1.5">請先選擇甜度與冰塊。</p>
                        </div>

                        <ul x-show="drinkLines({{ $item->id }}).length" x-cloak class="mt-3 divide-y divide-hairline border-t border-hairline">
                            <template x-for="line in drinkLines({{ $item->id }})" :key="line.key">
                                <li class="flex items-center justify-between gap-3 py-2">
                                    <span class="text-[15px] text-ink" x-text="lineLabel(line)"></span>
                                    <div class="shrink-0 flex items-center bg-fill rounded-[9px]">
                                        <button type="button" @click="changeLine(line, -1)" aria-label="減少" class="{{ $stepBtn }}">−</button>
                                        <span class="w-9 h-8 leading-8 text-center border-x border-hairline text-ink text-[15px] font-medium num" x-text="line.qty"></span>
                                        <button type="button" @click="changeLine(line, 1)" aria-label="增加" class="{{ $stepBtn }}">+</button>
                                    </div>
                                </li>
                            </template>
                        </ul>

                @endif
            </div>
        @endforeach
    @endforeach
</div>
