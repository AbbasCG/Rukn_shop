<x-guest-layout>
    @include('auth.partials.heading', [
        'eyebrow' => __('auth.ui.eyebrow_security'),
        'title' => __('auth.confirm.title'),
        'subtitle' => __('auth.confirm.helper'),
    ])

    <form method="POST" action="{{ r('password.confirm') }}" class="space-y-5">
        @csrf

        <div>
            <x-input-label for="password" :value="__('auth.confirm.password_label')" />
            <x-text-input
                id="password"
                type="password"
                name="password"
                toggle
                required
                autofocus
                autocomplete="current-password"
                placeholder="{{ __('auth.confirm.password_placeholder') }}" />
            <x-input-error :messages="$errors->get('password')" />
        </div>

        <button type="submit" class="btn-primary btn-shine w-full">
            {{ __('auth.confirm.submit') }}
        </button>

        <div class="text-center">
            <a href="{{ url()->previous() !== url()->current() ? url()->previous() : r('home') }}" class="inline-flex items-center gap-2 rounded text-sm font-medium text-primary-800/70 transition hover:text-accent-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-accent-400/60">
                <svg class="h-4 w-4 rtl:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5M11 18l-6-6 6-6" /></svg>
                {{ __('auth.confirm.back') }}
            </a>
        </div>
    </form>
</x-guest-layout>
