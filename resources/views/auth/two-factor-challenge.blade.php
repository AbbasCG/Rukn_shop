<x-guest-layout>
    <x-auth-session-status class="mb-6" :status="session('status')" />

    @include('auth.partials.heading', [
        'eyebrow' => __('auth.ui.eyebrow_security'),
        'title' => __('two_factor.challenge.title'),
        'subtitle' => __('two_factor.challenge.intro', ['minutes' => \App\Support\TwoFactor::MINUTES]),
    ])

    @if ($email)
        <p class="-mt-4 mb-8 inline-flex items-center gap-2 rounded-full bg-sand-100 px-4 py-2 text-sm text-primary-800/80">
            <svg class="h-4 w-4 shrink-0 text-oud-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <rect x="3" y="5" width="18" height="14" rx="2.5" /><path d="m4 7 8 6 8-6" />
            </svg>
            <span class="sr-only">{{ __('auth.ui.sent_to') }}</span>
            <span class="font-semibold text-primary-800" dir="ltr">{{ $email }}</span>
        </p>
    @endif

    <form method="POST" action="{{ r('two-factor.challenge') }}" class="space-y-5">
        @csrf
        <div>
            <x-input-label for="code" :value="__('two_factor.challenge.code_label')" />
            <x-text-input id="code" name="code" type="text" inputmode="numeric" pattern="[0-9 ]*" maxlength="7"
                autocomplete="one-time-code" required autofocus dir="ltr"
                aria-describedby="code-hint"
                class="h-16 text-center font-heading text-3xl tracking-[0.5em]" />
            <p id="code-hint" class="mt-2 text-xs text-primary-800/55">{{ __('auth.ui.code_hint') }}</p>
            <x-input-error :messages="$errors->get('code')" />
        </div>

        <button type="submit" class="btn-primary btn-shine w-full">
            {{ __('two_factor.challenge.submit') }}
        </button>
    </form>

    <div class="mt-6 flex flex-wrap items-center justify-between gap-4 text-sm">
        @if ($resendWait !== null)
            <form method="POST" action="{{ r('two-factor.resend') }}">
                @csrf
                <button type="submit" class="rounded font-medium text-primary-800/75 underline decoration-accent-400/60 underline-offset-4 transition hover:text-accent-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-accent-400/60">{{ __('two_factor.challenge.resend') }}</button>
            </form>
        @else
            <span></span>
        @endif
        <a href="{{ r('login') }}" class="inline-flex items-center gap-2 rounded font-medium text-primary-800/70 transition hover:text-accent-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-accent-400/60">
            <svg class="h-4 w-4 rtl:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5M11 18l-6-6 6-6" /></svg>
            {{ __('two_factor.challenge.back') }}
        </a>
    </div>
    <p class="mt-6 border-t border-primary-800/10 pt-6 text-xs leading-relaxed text-primary-800/55">{{ __('two_factor.challenge.spam_hint') }}</p>
</x-guest-layout>
