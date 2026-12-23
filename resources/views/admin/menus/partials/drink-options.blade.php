{{-- 飲料可選的甜度／冰塊（只有商品種類為「飲料」時顯示）。$menu 可為 null（新增時） --}}
@php
    $groups = [
        ['sugar', '甜度', config('ordering.sugar_levels'), $menu?->sugar_options, \App\Models\MenuItem::FIXED_SUGAR],
        ['ice', '冰塊', config('ordering.ice_levels'), $menu?->ice_options, \App\Models\MenuItem::FIXED_ICE],
    ];
@endphp
<div x-show="type === 'drink'" x-cloak class="rounded-[10px] bg-canvas p-4 space-y-5">
    <div>
        <p class="text-[14px] font-semibold text-ink">飲料選項限制</p>
        <p class="text-[13px] text-ink-2">例如：僅限冰飲、最低微糖、固定糖冰</p>
    </div>
    @foreach($groups as [$field, $label, $levels, $current, $fixedLabel])
        @php
            $currentMode = $current === null ? 'all' : ($current === [] ? 'fixed' : 'custom');
            $mode = old("{$field}_mode", $currentMode);
            $checked = old("{$field}_options", $current ?: []);
        @endphp
        <div x-data="{ mode: @js($mode) }">
            <p class="ui-label">{{ $label }}</p>
            {{-- 分段控制：radio 藏起來，由外層 label 呈現選取狀態 --}}
            <div class="ui-segmented">
                @foreach(['all' => '全部可選', 'custom' => '指定可選', 'fixed' => '店家固定'] as $value => $text)
                    <label :class="mode === '{{ $value }}' && 'is-on'" class="cursor-pointer has-focus-visible:outline-2 has-focus-visible:outline-tint">
                        <input type="radio" name="{{ $field }}_mode" value="{{ $value }}" x-model="mode" class="sr-only"> {{ $text }}
                    </label>
                @endforeach
            </div>
            <p x-show="mode === 'fixed'" x-cloak class="ui-hint">點餐者不能選，訂單記為「{{ $fixedLabel }}」。</p>
            <div x-show="mode === 'custom'" x-cloak class="mt-2 flex flex-wrap gap-2">
                @foreach($levels as $level)
                    <label class="inline-flex items-center h-8 px-3 rounded-[8px] text-[14px] cursor-pointer bg-cell text-ink ring-1 ring-hairline has-checked:bg-tint-soft has-checked:text-tint has-checked:ring-tint has-focus-visible:outline-2 has-focus-visible:outline-tint">
                        <input type="checkbox" name="{{ $field }}_options[]" value="{{ $level }}" @checked(in_array($level, $checked, true)) class="sr-only"> {{ $level }}
                    </label>
                @endforeach
            </div>
        </div>
    @endforeach
</div>
