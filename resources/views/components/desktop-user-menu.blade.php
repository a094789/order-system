{{-- 側欄左下角的帳號選單：設定、深淺色、登出 --}}
<div class="ui-me" x-data="{ open: false }" @click.outside="open = false" @keydown.escape="open = false">
    <button type="button" class="ui-me-btn" @click="open = ! open" :aria-expanded="open.toString()" aria-label="帳號選單" data-test="sidebar-menu-button">
        <span class="ui-avatar">{{ auth()->user()->initials() }}</span>
        <span class="ui-text min-w-0">
            <span class="block truncate font-medium">{{ auth()->user()->name }}</span>
            <small class="block truncate text-[12px] text-ink-2">{{ auth()->user()->email }}</small>
        </span>
    </button>
    <div class="ui-menu left-[10px] bottom-[calc(100%-8px)] !w-[212px]" x-show="open" x-cloak>
        <a href="{{ route(auth()->user()->isSso() ? 'appearance.edit' : 'security.edit') }}" class="ui-menu-item" wire:navigate><x-ui.icon name="settings" />{{ __('Settings') }}</a>
        <hr>
        <div class="ui-segmented" role="group" aria-label="{{ __('Appearance') }}">
            @foreach (['light' => 'sun', 'dark' => 'moon', 'system' => 'screen'] as $mode => $icon)
                <button type="button" @click="$flux.appearance = '{{ $mode }}'" :class="$flux.appearance === '{{ $mode }}' && 'is-on'" :aria-pressed="($flux.appearance === '{{ $mode }}').toString()"
                        title="{{ __(ucfirst($mode)) }}" aria-label="{{ __(ucfirst($mode)) }}"><x-ui.icon :name="$icon" /></button>
            @endforeach
        </div>
        <hr>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="ui-menu-item" data-test="logout-button"><x-ui.icon name="logout" />{{ __('Log out') }}</button>
        </form>
    </div>
</div>
