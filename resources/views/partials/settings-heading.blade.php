<div class="px-1 mb-5">
    <h1 class="text-[34px] leading-tight font-bold tracking-tight text-ink">{{ __('Settings') }}</h1>
</div>

{{-- 帳號資訊 --}}
<div class="ui-card flex items-center gap-3 px-4 py-3 mb-6">
    <span class="flex size-12 shrink-0 items-center justify-center rounded-full bg-fill text-[17px] font-semibold text-ink-2">{{ auth()->user()->initials() }}</span>
    <div class="min-w-0">
        <p class="text-[17px] font-semibold text-ink truncate">{{ auth()->user()->name }}</p>
        <p class="text-[15px] text-ink-2 truncate">{{ auth()->user()->email }}</p>
    </div>
</div>
