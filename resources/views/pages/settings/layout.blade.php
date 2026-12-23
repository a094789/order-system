{{-- 設定頁：分段切換（安全性／外觀）、內容區、登出 --}}
<div>
    <nav class="ui-segmented mb-6" aria-label="{{ __('Settings') }}">
        @unless(auth()->user()->isSso())<a href="{{ route('security.edit') }}" wire:navigate @class(['is-on' => request()->routeIs('security.edit')])>{{ __('Security') }}</a>@endunless
        <a href="{{ route('appearance.edit') }}" wire:navigate @class(['is-on' => request()->routeIs('appearance.edit')])>{{ __('Appearance') }}</a>
    </nav>

    <div class="mb-3">
        <h2 class="text-[16px] font-semibold text-ink">{{ $heading ?? '' }}</h2>
        @if (! empty($subheading))
            <p class="mt-0.5 text-[14px] text-ink-2">{{ $subheading }}</p>
        @endif
    </div>

    <div class="w-full">
        {{ $slot }}
    </div>

    <form method="POST" action="{{ route('logout') }}" class="mt-10">
        @csrf
        <button type="submit" class="ui-btn ui-btn-danger" data-test="logout-button">
            {{ __('Log out') }}
        </button>
    </form>
</div>
