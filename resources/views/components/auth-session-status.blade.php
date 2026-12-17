@props([
    'status',
])

@if ($status)
    <div {{ $attributes->merge(['class' => 'font-medium text-[15px] text-go']) }}>
        {{ $status }}
    </div>
@endif
