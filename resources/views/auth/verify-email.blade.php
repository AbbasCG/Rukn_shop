<x-guest-layout>
    @include('auth.partials.heading', [
        'eyebrow' => __('auth.ui.eyebrow_account'),
        'title' => __('auth.verify.title'),
        'subtitle' => __('auth.verify.subtitle'),
    ])

    {{-- Envelope illustration + explanation --}}
    <div class="mb-6 flex items-start gap-4 rounded-3xl bg-sand-100/70 p-5">
        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-white text-oud-500 shadow-soft" aria-hidden="true">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                <rect x="3" y="5" width="18" height="14" rx="2.5" /><path d="m4 7 8 6 8-6" />
            </svg>
        </span>
        <p class="text-sm leading-relaxed text-primary-800/80">{{ __('auth.verify.message') }}</p>
    </div>

    @if (session('status') == 'verification-link-sent')
        <x-auth-session-status class="mb-6" :status="__('auth.verify.resent')" />
    @endif

    <div class="space-y-3">
        <form method="POST" action="{{ r('verification.send') }}">
            @csrf
            <button type="submit" class="btn-primary btn-shine w-full">
                {{ __('auth.verify.resend') }}
            </button>
        </form>

        <form method="POST" action="{{ r('logout') }}">
            @csrf
            <button type="submit" class="btn-ghost w-full">
                {{ __('auth.verify.logout') }}
            </button>
        </form>
    </div>

    <p class="mt-8 border-t border-primary-800/10 pt-6 text-center text-sm text-primary-800/65">
        {{ __('auth.verify.not_received') }}
        <span class="mt-1 block">{{ __('auth.verify.help') }}</span>
    </p>
</x-guest-layout>
