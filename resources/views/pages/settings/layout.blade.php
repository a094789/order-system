{{-- 設定頁：分段切換（安全性／外觀）、內容區、登出 --}}
<div>
    <nav class="ui-segmented mb-6" aria-label="{{ __('Settings') }}">
        <a href="{{ route('security.edit') }}" wire:navigate @class(['is-on' => request()->routeIs('security.edit')])>{{ __('Security') }}</a>
        <a href="{{ route('appearance.edit') }}" wire:navigate @class(['is-on' => request()->routeIs('appearance.edit')])>{{ __('Appearance') }}</a>
    </nav>

    <div class="px-1 mb-3">
        <h2 class="text-[20px] font-semibold text-ink">{{ $heading ?? '' }}</h2>
        @if (! empty($subheading))
            <p class="mt-0.5 text-[15px] text-ink-2">{{ $subheading }}</p>
        @endif
    </div>

    <div class="w-full">
        {{ $slot }}
    </div>

    <form method="POST" action="{{ route('logout') }}" class="mt-10">
        @csrf
        <button type="submit" class="ui-card w-full px-4 py-3 text-[17px] text-stop text-center hover:bg-fill transition-colors" data-test="logout-button">
            {{ __('Log out') }}
        </button>
    </form>
</div>
