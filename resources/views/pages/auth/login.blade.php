<x-layouts::auth :title="__('Log in')">
    <div class="flex flex-col gap-6">
        <x-auth-header :title="__('Log in to your account')" :description="App\Support\CyutSso::enabled() ? '圖資處教職員請用學校帳號登入' : __('Enter your email and password below to log in')" />

        <!-- Session Status -->
        <x-auth-session-status class="text-center" :status="session('status')" />

        {{-- Passkey 在 config/fortify.php 啟用後才顯示 --}}
        @if (Laravel\Fortify\Features::enabled(Laravel\Fortify\Features::passkeys()))
            <x-passkey-verify />
        @endif

        @php($sso = App\Support\CyutSso::enabled())
        @error('sso')
            <p class="text-sm text-center text-red-600 dark:text-red-400" role="alert" data-test="sso-error">{{ $message }}</p>
        @enderror
        @if ($sso)
            <flux:button variant="primary" :href="route('sso.redirect')" class="w-full" data-test="sso-button">使用學校帳號登入</flux:button>
        @endif

        {{-- 啟用學校登入後，本地帳號的表單收合起來 --}}
        <details @if (! $sso || $errors->hasAny(['email', 'password'])) open @endif class="group">
        <summary @class(['text-sm text-center cursor-pointer text-zinc-600 dark:text-zinc-400', 'hidden' => ! $sso])>使用本地帳號登入</summary>
        <form method="POST" action="{{ route('login.store') }}" @class(['flex flex-col gap-6', 'mt-6' => $sso])>
            @csrf

            <!-- Email Address -->
            <flux:input
                name="email"
                :label="__('Email address')"
                :value="old('email')"
                type="email"
                required
                autofocus
                autocomplete="email"
                placeholder="email@example.com"
            />

            <!-- Password -->
            <div class="relative">
                <flux:input
                    name="password"
                    :label="__('Password')"
                    type="password"
                    required
                    autocomplete="current-password"
                    :placeholder="__('Password')"
                    viewable
                />

                @if (Route::has('password.request'))
                    <flux:link class="absolute top-0 text-sm end-0" :href="route('password.request')" wire:navigate>
                        {{ __('Forgot your password?') }}
                    </flux:link>
                @else
                    <p class="mt-2 text-[13px] text-ink-2">忘記密碼請聯絡管理員重設。</p>
                @endif
            </div>

            <!-- Remember Me -->
            <flux:checkbox name="remember" :label="__('Remember me')" :checked="old('remember')" />

            <div class="flex items-center justify-end">
                <flux:button variant="primary" type="submit" class="w-full" data-test="login-button">
                    {{ __('Log in') }}
                </flux:button>
            </div>
        </form>
        </details>

        @unless ($sso)
        <div class="space-x-1 text-sm text-center rtl:space-x-reverse text-zinc-600 dark:text-zinc-400">
            <span>{{ __('Don\'t have an account?') }}</span>
            <flux:link :href="route('register')" wire:navigate>{{ __('Sign up') }}</flux:link>
        </div>
        @endunless
    </div>
</x-layouts::auth>
