{{-- 數字卡：上面說明、下面數字；slot 放補充（例如和去年比較） --}}
@props(['label', 'value', 'tone' => 'text-ink'])

<div {{ $attributes->class('ui-card-pad') }}>
    <p class="text-[13px] font-medium text-ink-2">{{ $label }}</p>
    <p class="mt-1 text-[20px] sm:text-[24px] leading-tight font-semibold tracking-tight num {{ $tone }}">{{ $value }}</p>
    {{ $slot }}
</div>
