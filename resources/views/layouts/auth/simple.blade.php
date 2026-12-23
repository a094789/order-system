<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-canvas text-ink antialiased">
        <div class="flex min-h-svh flex-col items-center justify-center gap-6 px-4 py-10">
            <div class="flex w-full max-w-[400px] flex-col gap-5">
                <a href="{{ route('home') }}" class="ui-brand justify-center !p-0 !text-[17px]" wire:navigate>
                    <span class="ui-logo"><x-app-logo-icon class="fill-current" /></span>
                    <span>{{ config('app.name', '訂餐系統') }}</span>
                </a>
                <div class="ui-card ui-guest-card flex flex-col gap-5">
                    {{ $slot }}
                </div>
            </div>
        </div>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
