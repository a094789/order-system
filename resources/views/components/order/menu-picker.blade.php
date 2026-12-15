{{--
    點餐商品清單（兩欄）：餐點用數量加減；點飲料卡片展開甜度冰塊，選好後加入。
    必須放在 x-data="orderForm(...)" 裡面使用（見 <x-order.script />）。
--}}
@props(['menuItems', 'orderable' => true])

<div class="space-y-3">
    @foreach($menuItems->groupBy('category') as $category => $items)
        @if($category)
            <h3 class="text-sm font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide pt-2">{{ $category }}</h3>
        @endif
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3 items-start">
        @foreach($items as $item)
            @php($interactive = $orderable && $item->isDrink())
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-4 transition"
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
                            {{ $item->name }}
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
                            <select x-model="sel[{{ $item->id }}].sugar" @change="err[{{ $item->id }}] = false" aria-label="甜度"
                                    class="flex-1 min-w-24 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white text-sm px-2 py-1.5">
                                <option value="">甜度</option>
                                @foreach(config('ordering.sugar_levels') as $level)
                                    <option value="{{ $level }}">{{ $level }}</option>
                                @endforeach
                            </select>
                            <select x-model="sel[{{ $item->id }}].ice" @change="err[{{ $item->id }}] = false" aria-label="冰塊"
                                    class="flex-1 min-w-24 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white text-sm px-2 py-1.5">
                                <option value="">冰塊</option>
                                @foreach(config('ordering.ice_levels') as $level)
                                    <option value="{{ $level }}">{{ $level }}</option>
                                @endforeach
                            </select>
                            <button type="button" @click="addDrink({{ $item->id }})"
                                    class="shrink-0 bg-indigo-500 hover:bg-indigo-600 text-white text-sm font-medium px-3 py-1.5 rounded-lg">＋ 加入</button>
                        </div>
                        <p x-show="err[{{ $item->id }}]" x-cloak class="text-xs text-red-500 mt-1">請先選擇甜度與冰塊。</p>
                        </div>

                        <ul x-show="drinkLines({{ $item->id }}).length" x-cloak class="mt-3 divide-y divide-gray-100 dark:divide-gray-700 border-t border-gray-100 dark:border-gray-700">
                            <template x-for="line in drinkLines({{ $item->id }})" :key="line.key">
                                <li class="flex items-center justify-between gap-3 py-2 text-sm">
                                    <span class="text-gray-700 dark:text-gray-300" x-text="(line.sugar || '未選甜度') + '／' + (line.ice || '未選冰塊')"></span>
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
        </div>
    @endforeach
</div>
