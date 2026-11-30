<x-guest-layout>
    <x-auth-session-status class="mb-6" :status="session('status')" />

    @include('auth.partials.heading', [
        'eyebrow' => __('auth.ui.eyebrow_account'),
        'title' => __('auth.login.title'),
        'subtitle' => __('auth.login.subtitle'),
    ])

    <form method="POST" action="{{ r('login') }}" class="space-y-5">
        @csrf

        <div>
            <x-input-label for="email" :value="__('auth.login.email_label')" />
            <x-text-input
                id="email"
                type="email"
                name="email"
                :value="old('email')"
                required
                autofocus
                autocomplete="username"
                dir="ltr"
                class="rtl:text-end"
                placeholder="{{ __('auth.login.email_placeholder') }}" />
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <div>
            <div class="flex items-baseline justify-between gap-4">
                <x-input-label for="password" :value="__('auth.login.password_label')" />
                @if (Route::has('password.request'))
                    <a class="mb-2 rounded text-sm font-medium text-primary-800/70 underline-offset-4 transition hover:text-accent-500 hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-accent-400/60" href="{{ r('password.request') }}">
                        {{ __('auth.login.forgot') }}
                    </a>
                @endif
            </div>
            <x-text-input
                id="password"
                type="password"
                name="password"
                toggle
                required
                autocomplete="current-password"
                placeholder="{{ __('auth.login.password_placeholder') }}" />
            <x-input-error :messages="$errors->get('password')" />
        </div>

        <label for="remember_me" class="inline-flex cursor-pointer items-center gap-3 text-sm text-primary-800/75">
            <input
                id="remember_me"
                type="checkbox"
                class="h-5 w-5 cursor-pointer rounded-md border-primary-800/20 text-accent-400 focus:ring-accent-400/40"
                name="remember">
            <span>{{ __('auth.login.remember') }}</span>
        </label>

        <button type="submit" class="btn-primary btn-shine w-full">
            {{ __('auth.login.submit') }}
            <svg class="h-4 w-4 rtl:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6" /></svg>
        </button>
    </form>

    <div class="mt-8 space-y-3 border-t border-primary-800/10 pt-6 text-center text-sm text-primary-800/70">
        <p>
            {{ __('auth.login.no_account') }}
            <a href="{{ r('register') }}" class="font-semibold text-primary-800 underline decoration-accent-400/60 underline-offset-4 transition hover:text-accent-500">{{ __('auth.login.create_one') }}</a>
        </p>
        <p>
            {{ __('auth.ui.guest_order_prefix') }}
            <a href="{{ r('orders.lookup') }}" class="font-semibold text-primary-800 underline decoration-accent-400/60 underline-offset-4 transition hover:text-accent-500">{{ __('auth.ui.guest_order_link') }}</a>
        </p>
    </div>
</x-guest-layout>
