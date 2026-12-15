{{-- 飲料可選的甜度／冰塊（只有商品種類為「飲料」時顯示）。$menu 可為 null（新增時） --}}
@php
    $groups = [
        ['sugar', '甜度', config('ordering.sugar_levels'), $menu?->sugar_options, \App\Models\MenuItem::FIXED_SUGAR],
        ['ice', '冰塊', config('ordering.ice_levels'), $menu?->ice_options, \App\Models\MenuItem::FIXED_ICE],
    ];
@endphp
<div x-show="type === 'drink'" x-cloak class="rounded-lg border border-gray-200 dark:border-gray-700 p-4 space-y-4">
    <p class="text-sm font-medium text-gray-700 dark:text-gray-300">飲料選項限制 <span class="text-xs font-normal text-gray-400">（例如：僅限冰飲、最低微糖、固定糖冰）</span></p>
    @foreach($groups as [$field, $label, $levels, $current, $fixedLabel])
        @php
            $currentMode = $current === null ? 'all' : ($current === [] ? 'fixed' : 'custom');
            $mode = old("{$field}_mode", $currentMode);
            $checked = old("{$field}_options", $current ?: []);
        @endphp
        <div x-data="{ mode: @js($mode) }">
            <p class="text-sm text-gray-700 dark:text-gray-300 mb-1.5">{{ $label }}</p>
            <div class="flex flex-wrap gap-x-4 gap-y-1 text-sm text-gray-700 dark:text-gray-300">
                <label class="inline-flex items-center gap-1.5"><input type="radio" name="{{ $field }}_mode" value="all" x-model="mode"> 全部可選</label>
                <label class="inline-flex items-center gap-1.5"><input type="radio" name="{{ $field }}_mode" value="custom" x-model="mode"> 指定可選</label>
                <label class="inline-flex items-center gap-1.5"><input type="radio" name="{{ $field }}_mode" value="fixed" x-model="mode"> 店家固定（不可選，訂單記為「{{ $fixedLabel }}」）</label>
            </div>
            <div x-show="mode === 'custom'" x-cloak class="mt-2 flex flex-wrap gap-2">
                @foreach($levels as $level)
                    <label class="inline-flex items-center gap-1.5 border border-gray-300 dark:border-gray-600 rounded-lg px-2.5 py-1 text-sm text-gray-700 dark:text-gray-300 has-checked:border-indigo-500 has-checked:bg-indigo-50 dark:has-checked:bg-indigo-900/40">
                        <input type="checkbox" name="{{ $field }}_options[]" value="{{ $level }}" @checked(in_array($level, $checked, true)) class="rounded-sm"> {{ $level }}
                    </label>
                @endforeach
            </div>
        </div>
    @endforeach
</div>
