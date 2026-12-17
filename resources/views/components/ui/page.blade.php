{{--
    頁面外框：返回連結、大標題、副標題、右上角動作按鈕
    $back：上一層網址；$backLabel：上一層名稱；$width：內容寬度（narrow／default／wide／full）
    slot actions：標題右側的按鈕
--}}
@props(['title', 'subtitle' => null, 'back' => null, 'backLabel' => '返回', 'width' => 'default'])

@php
    $max = [
        'narrow' => 'max-w-2xl',
        'default' => 'max-w-3xl',
        'wide' => 'max-w-5xl',
        'full' => 'max-w-7xl',
    ][$width] ?? 'max-w-3xl';
@endphp

<div {{ $attributes->class([$max, 'mx-auto px-4 sm:px-6 py-4 sm:py-6']) }}>
    @if($back)
        <a href="{{ $back }}" class="inline-flex items-center gap-0.5 -ml-1 text-[17px] text-tint hover:opacity-70">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
            {{ $backLabel }}
        </a>
    @endif

    <header @class(['flex flex-wrap items-end justify-between gap-x-4 gap-y-3 mb-5', 'mt-3' => $back])>
        <div class="min-w-0 px-1">
            <h1 @class([
                'font-bold tracking-tight text-ink leading-tight',
                'text-[28px] sm:text-[34px]' => $back,
                'text-[34px]' => ! $back,
            ])>{{ $title }}</h1>
            @if($subtitle)
                <p class="mt-1 text-[15px] text-ink-2">{{ $subtitle }}</p>
            @endif
        </div>
        @isset($actions)
            <div class="flex items-center gap-2 shrink-0">{{ $actions }}</div>
        @endisset
    </header>

    {{ $slot }}
</div>
