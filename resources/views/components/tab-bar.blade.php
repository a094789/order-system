{{-- 手機底部分頁列：寬螢幕改用左側側邊欄，這裡不顯示 --}}
@php
    $tabs = [
        ['訂餐', 'shopping-bag', route('menu.index'), request()->routeIs('menu.*')],
        ['訂單', 'clipboard-document-list', route('orders.index'), request()->routeIs('orders.*')],
        ['錢包', 'wallet', route('wallet.index'), request()->routeIs('wallet.*')],
    ];
    if (auth()->user()->isAdmin()) {
        $tabs[] = ['後台', 'squares-2x2', route('admin.dashboard'), request()->routeIs('admin.*')];
    }
    $tabs[] = ['帳號', 'user-circle', route(auth()->user()->isSso() ? 'appearance.edit' : 'security.edit'), request()->routeIs('security.*', 'appearance.*', 'two-factor.*')];
@endphp

<nav aria-label="主要分頁"
     class="lg:hidden fixed inset-x-0 bottom-0 z-30 border-t border-hairline bg-cell"
     style="padding-bottom: env(safe-area-inset-bottom)">
    <ul class="flex">
        @foreach($tabs as [$label, $icon, $url, $on])
            <li class="flex-1">
                <a href="{{ $url }}" @if($on) aria-current="page" @endif
                   @class(['flex flex-col items-center justify-center gap-0.5 h-[3.25rem] text-[10px] font-medium',
                           'text-tint' => $on, 'text-ink-2' => ! $on])>
                    <flux:icon :name="$icon" :variant="$on ? 'solid' : 'outline'" class="size-6" />
                    {{ $label }}
                </a>
            </li>
        @endforeach
    </ul>
</nav>
