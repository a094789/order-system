{{--
    頁面內容外框。標題由 <x-app-layout title> 顯示在頂列，這裡只放返回連結、補充說明與動作按鈕
    $back：上一層網址；$backLabel：上一層名稱；$width：narrow 給單欄表單用；其餘頁面一律 1160px，與短網址系統相同
    slot actions：右側的按鈕；$subtitle 也可以用 slot 傳入（要放標籤時）
--}}
@props(['subtitle' => null, 'back' => null, 'backLabel' => '返回', 'width' => 'default'])

@php
    $max = $width === 'narrow' ? 'max-w-2xl' : 'max-w-[1160px]';
    // 後台各功能在左側選單都點得到，寬螢幕不需要「返回後台」；手機沒有側欄才顯示
    $mobileOnly = $back === route('admin.dashboard');
@endphp

<div {{ $attributes->class([$max, 'mx-auto px-4 lg:px-6 py-4 lg:py-6']) }}>
    @if($back || isset($actions))
        <div @class(['flex flex-wrap items-center justify-between gap-x-4 gap-y-3', 'mb-4' => ! $subtitle, 'mb-2' => $subtitle, 'lg:hidden' => $mobileOnly && ! isset($actions)])>
            @if($back)
                <a href="{{ $back }}" @class(['inline-flex items-center gap-1 -ml-1 text-[13px] font-medium text-ink-2 hover:text-ink', 'lg:hidden' => $mobileOnly])>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                    {{ $backLabel }}
                </a>
            @endif
            @isset($actions)
                <div class="flex items-center gap-2 shrink-0 ml-auto">{{ $actions }}</div>
            @endisset
        </div>
    @endif
    @if($subtitle)
        <div class="mb-4 text-[14px] text-ink-2">{{ $subtitle }}</div>
    @endif

    {{ $slot }}
</div>
