<x-guest-layout>
    @include('auth.partials.heading', [
        'eyebrow' => __('auth.ui.eyebrow_security'),
        'title' => __('auth.reset.title'),
        'subtitle' => __('auth.reset.subtitle'),
    ])

    <form method="POST" action="{{ r('password.store') }}" class="space-y-5">
        @csrf

        <!-- Password Reset Token -->
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <div>
            <x-input-label for="email" :value="__('auth.reset.email_label')" />
            <x-text-input
                id="email"
                type="email"
                name="email"
                :value="old('email', $request->email)"
                required
                autofocus
                autocomplete="username"
                dir="ltr"
                class="rtl:text-end"
                placeholder="{{ __('auth.reset.email_placeholder') }}" />
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <div>
            <x-input-label for="password" :value="__('auth.reset.password_label')" />
            <x-text-input
                id="password"
                type="password"
                name="password"
                toggle
                required
                autocomplete="new-password"
                aria-describedby="password-hint"
                placeholder="{{ __('auth.reset.password_placeholder') }}" />
            <p id="password-hint" class="mt-2 text-xs text-primary-800/55">{{ __('auth.register.password_hint') }}</p>
            <x-input-error :messages="$errors->get('password')" />
        </div>

        <div>
            <x-input-label for="password_confirmation" :value="__('auth.reset.confirm_label')" />
            <x-text-input
                id="password_confirmation"
                type="password"
                name="password_confirmation"
                toggle
                required
                autocomplete="new-password"
                placeholder="{{ __('auth.reset.password_placeholder') }}" />
            <x-input-error :messages="$errors->get('password_confirmation')" />
        </div>

        <button type="submit" class="btn-primary btn-shine w-full">
            {{ __('auth.reset.submit') }}
        </button>
    </form>
</x-guest-layout>
