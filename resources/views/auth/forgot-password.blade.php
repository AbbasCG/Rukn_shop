<x-guest-layout>
    <x-auth-session-status class="mb-6" :status="session('status')" />

    @include('auth.partials.heading', [
        'eyebrow' => __('auth.ui.eyebrow_security'),
        'title' => __('auth.forgot.title'),
        'subtitle' => __('auth.forgot.helper'),
    ])

    <form method="POST" action="{{ r('password.email') }}" class="space-y-5">
        @csrf

        <div>
            <x-input-label for="email" :value="__('auth.forgot.email_label')" />
            <x-text-input
                id="email"
                type="email"
                name="email"
                :value="old('email')"
                required
                autofocus
                autocomplete="email"
                dir="ltr"
                class="rtl:text-end"
                placeholder="{{ __('auth.forgot.email_placeholder') }}" />
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <button type="submit" class="btn-primary btn-shine w-full">
            {{ __('auth.forgot.submit') }}
        </button>

        <div class="text-center">
            <a href="{{ r('login') }}" class="inline-flex items-center gap-2 rounded text-sm font-medium text-primary-800/70 transition hover:text-accent-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-accent-400/60">
                <svg class="h-4 w-4 rtl:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5M11 18l-6-6 6-6" /></svg>
                {{ __('auth.forgot.back_to_login') }}
            </a>
        </div>
    </form>

    {{-- Guest customers have no password: point them to their order instead --}}
    <div class="mt-8 flex items-start gap-3 rounded-3xl bg-sand-100/70 p-5 text-sm text-primary-800/75">
        <svg class="mt-0.5 h-5 w-5 shrink-0 text-oud-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M4 7.5 12 3l8 4.5v9L12 21l-8-4.5z" /><path d="M4 7.5 12 12l8-4.5M12 12v9" />
        </svg>
        <p>
            {{ __('auth.forgot.no_account') }}
            <a href="{{ r('orders.lookup') }}" class="font-semibold text-primary-800 underline decoration-accent-400/60 underline-offset-4 transition hover:text-accent-500">{{ __('auth.forgot.find_order') }}</a>
        </p>
    </div>
</x-guest-layout>
