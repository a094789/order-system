{{--
    點餐商品清單（兩欄、可模糊搜尋）：餐點用數量加減；點飲料卡片展開甜度冰塊，選好後加入。
    必須放在 x-data="orderForm(...)" 裡面使用（見 <x-order.script />）。
--}}
@props(['menuItems', 'orderable' => true])

{{-- 搜尋框：字序比對（珍奶 → 珍珠奶茶）＋容許錯一個字，結果依相關程度排序 --}}
<div class="sticky top-0 z-10 -mx-1 px-1 pt-1 pb-3 bg-gray-100 dark:bg-gray-900">
    <div class="relative">
        <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 10.5a6.5 6.5 0 11-13 0 6.5 6.5 0 0113 0z"/></svg>
        <input type="search" x-model="q" placeholder="搜尋品項，例如：珍奶、哈拿、去冰" aria-label="搜尋品項" autocomplete="off"
               @input="if (!$event.isComposing) runSearch()" @compositionend="runSearch()" @keydown.escape="clearSearch()"
               class="w-full border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-800 text-gray-900 dark:text-white pl-9 pr-9 py-2.5 text-sm [&::-webkit-search-cancel-button]:hidden">
        <button type="button" x-show="q" x-cloak @click="clearSearch()" aria-label="清除搜尋"
                class="absolute right-2 top-1/2 -translate-y-1/2 w-6 h-6 rounded-full text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700 flex items-center justify-center">✕</button>
    </div>
    <p x-show="searching" x-cloak class="text-xs text-gray-500 dark:text-gray-400 mt-2" x-text="resultCount ? `找到 ${resultCount} 個品項` : ''"></p>
</div>

<p x-show="searching && resultCount === 0" x-cloak class="text-center text-sm text-gray-500 dark:text-gray-400 py-8">找不到符合的品項</p>

@php($toppings = $menuItems->filter->isTopping())
<div class="grid grid-cols-1 md:grid-cols-2 gap-3 items-start">
    @foreach($menuItems->reject->isTopping()->groupBy('category') as $category => $items)
        @if($category)
            <h3 x-show="!searching" class="md:col-span-2 text-sm font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide pt-2">{{ $category }}</h3>
        @endif
        @foreach($items as $item)
            @php($interactive = $orderable && $item->isDrink())
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-4 transition"
                 x-show="shown({{ $item->id }})" :style="searching ? { order: rankOf({{ $item->id }}) } : {}"
                 @if($interactive) :class="open[{{ $item->id }}] && 'ring-2 ring-indigo-400 dark:ring-indigo-500'" @endif>
                @if($interactive)
                    <button type="button" @click="toggleDrink({{ $item->id }})"
                            :aria-expanded="open[{{ $item->id }}].toString()"
                            class="w-full flex items-center gap-4 text-left cursor-pointer rounded-lg -m-1 p-1 hover:bg-gray-50 dark:hover:bg-gray-700/50">
                @else
                    <div class="flex items-center gap-4">
                @endif
                    @if($item->image_path)
                        <img src="{{ Storage::url($item->image_path) }}" class="w-16 h-16 rounded-lg object-cover shrink-0">
                    @endif
                    <div class="flex-1 min-w-0">
                        <h4 class="font-medium text-gray-900 dark:text-white">
                            <span x-html="hl({{ $item->id }})">{{ $item->name }}</span>
                            @if($item->isDrink())
                                <span class="ml-1 align-middle bg-sky-100 dark:bg-sky-900 text-sky-700 dark:text-sky-300 text-xs font-normal px-2 py-0.5 rounded-full">飲料</span>
                            @endif
                        </h4>
                        @if($item->description)
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5 truncate">{{ $item->description }}</p>
                        @endif
                        @if(! $item->isDrink())
                            <p class="text-sm font-semibold text-indigo-600 dark:text-indigo-400 mt-1">NT${{ number_format($item->price, 0) }}</p>
                        @endif
                    </div>

                    @if($item->isDrink())
                        <span class="shrink-0 font-semibold text-indigo-600 dark:text-indigo-400">NT${{ number_format($item->price, 0) }}</span>
                    @elseif(! $orderable)
                        <span class="shrink-0 text-gray-400 dark:text-gray-500 text-sm">—</span>
                    @else
                        <div class="flex items-center gap-2 shrink-0">
                            <button type="button" @click="incFood({{ $item->id }}, -1)" aria-label="減少" class="w-8 h-8 rounded-full bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 flex items-center justify-center hover:bg-gray-200 dark:hover:bg-gray-600 font-bold text-lg leading-none">−</button>
                            <input type="number" min="0" max="999" inputmode="numeric"
                                   :value="foodQty({{ $item->id }})"
                                   @change="setFood({{ $item->id }}, $el.value); $el.value = foodQty({{ $item->id }})"
                                   class="qty-input w-14 text-center border border-gray-300 dark:border-gray-600 rounded-sm bg-white dark:bg-gray-700 text-gray-900 dark:text-white text-sm py-1">
                            <button type="button" @click="incFood({{ $item->id }}, 1)" aria-label="增加" class="w-8 h-8 rounded-full bg-indigo-500 text-white flex items-center justify-center hover:bg-indigo-600 font-bold text-lg leading-none">+</button>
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
                                    <span class="flex-1 min-w-24 text-center border border-dashed border-gray-300 dark:border-gray-600 rounded-lg text-gray-500 dark:text-gray-400 text-sm px-2 py-1.5" title="店家固定，無法調整">{{ $fixedLabel }}</span>
                                @else
                                    <select x-model="sel[{{ $item->id }}].{{ $field }}" @change="err[{{ $item->id }}] = false" aria-label="{{ $label }}"
                                            class="flex-1 min-w-24 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white text-sm px-2 py-1.5">
                                        <option value="">{{ $label }}</option>
                                        @foreach($levels as $level)
                                            <option value="{{ $level }}">{{ $level }}</option>
                                        @endforeach
                                    </select>
                                @endif
                            @endforeach
                            <button type="button" @click="addDrink({{ $item->id }})"
                                    class="shrink-0 bg-indigo-500 hover:bg-indigo-600 text-white text-sm font-medium px-3 py-1.5 rounded-lg">＋ 加入</button>
                        </div>
                        @if($toppings->isNotEmpty())
                            <div class="mt-2 flex flex-wrap items-center gap-1.5">
                                <span class="text-xs text-gray-500 dark:text-gray-400 mr-1">加料</span>
                                @foreach($toppings as $topping)
                                    <button type="button" @click="toggleTopping({{ $item->id }}, {{ $topping->id }})"
                                            :aria-pressed="hasTopping({{ $item->id }}, {{ $topping->id }}).toString()"
                                            :class="hasTopping({{ $item->id }}, {{ $topping->id }}) ? 'border-indigo-500 bg-indigo-50 text-indigo-700 dark:bg-indigo-900/50 dark:text-indigo-200' : 'border-gray-300 dark:border-gray-600 text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700'"
                                            class="text-xs border rounded-full px-2.5 py-1 transition">{{ $topping->name }} +{{ number_format($topping->price, 0) }}</button>
                                @endforeach
                            </div>
                        @endif
                        <p x-show="err[{{ $item->id }}]" x-cloak class="text-xs text-red-500 mt-1">請先選擇甜度與冰塊。</p>
                        </div>

                        <ul x-show="drinkLines({{ $item->id }}).length" x-cloak class="mt-3 divide-y divide-gray-100 dark:divide-gray-700 border-t border-gray-100 dark:border-gray-700">
                            <template x-for="line in drinkLines({{ $item->id }})" :key="line.key">
                                <li class="flex items-center justify-between gap-3 py-2 text-sm">
                                    <span class="text-gray-700 dark:text-gray-300" x-text="lineLabel(line)"></span>
                                    <div class="flex items-center gap-2">
                                        <button type="button" @click="changeLine(line, -1)" aria-label="減少" class="w-7 h-7 rounded-full bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 flex items-center justify-center hover:bg-gray-200 dark:hover:bg-gray-600 font-bold leading-none">−</button>
                                        <span class="w-8 text-center tabular-nums text-gray-900 dark:text-white" x-text="line.qty"></span>
                                        <button type="button" @click="changeLine(line, 1)" aria-label="增加" class="w-7 h-7 rounded-full bg-indigo-500 text-white flex items-center justify-center hover:bg-indigo-600 font-bold leading-none">+</button>
                                    </div>
                                </li>
                            </template>
                        </ul>

                @endif
            </div>
        @endforeach
    @endforeach
</div>
