{{-- 帳號資訊 --}}
<div class="ui-card flex items-center gap-3 px-4 py-3 mb-4">
    <span class="ui-avatar !w-10 !h-10">{{ auth()->user()->initials() }}</span>
    <div class="min-w-0">
        <p class="text-[15px] text-ink truncate">{{ auth()->user()->name }}</p>
        <p class="text-[13px] text-ink-2 truncate">{{ auth()->user()->email }}</p>
    </div>
</div>
