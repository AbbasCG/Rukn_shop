<section id="change-password" data-account-section class="card scroll-mt-28 p-6 sm:p-8" aria-labelledby="password-title">
    <header class="mb-6">
        <h2 id="password-title" class="font-heading text-2xl text-primary-800">{{ __('profile.password.title') }}</h2>
        <p class="mt-1 text-sm text-primary-800/60">{{ __('profile.password.subtitle') }}</p>
    </header>

    <form method="post" action="{{ r('password.update') }}" class="space-y-5">
        @csrf
        @method('put')

        <div class="md:max-w-md">
            <x-input-label for="update_password_current_password" :value="__('profile.password.current_label')" />
            <x-text-input id="update_password_current_password" name="current_password" type="password" toggle autocomplete="current-password" />
            <x-input-error :messages="$errors->updatePassword->get('current_password')" />
        </div>

        <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
            <div>
                <x-input-label for="update_password_password" :value="__('profile.password.new_label')" />
                <x-text-input id="update_password_password" name="password" type="password" toggle autocomplete="new-password" aria-describedby="update_password_hint" />
                <x-input-error :messages="$errors->updatePassword->get('password')" />
            </div>

            <div>
                <x-input-label for="update_password_password_confirmation" :value="__('profile.password.confirm_label')" />
                <x-text-input id="update_password_password_confirmation" name="password_confirmation" type="password" toggle autocomplete="new-password" />
                <x-input-error :messages="$errors->updatePassword->get('password_confirmation')" />
            </div>
        </div>
        <p id="update_password_hint" class="text-xs text-primary-800/55">{{ __('auth.register.password_hint') }}</p>

        <div class="flex flex-wrap items-center gap-4">
            <button type="submit" class="btn-primary">{{ __('profile.actions.save_password') }}</button>
            @if (session('status') === 'password-updated')
                <p
                    x-data="{ show: true }"
                    x-show="show"
                    x-transition
                    x-init="setTimeout(() => show = false, 4000)"
                    class="inline-flex items-center gap-2 text-sm font-medium text-emerald-700"
                    role="status">
                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M16.7 5.3a1 1 0 0 1 0 1.4l-8 8a1 1 0 0 1-1.4 0l-4-4a1 1 0 1 1 1.4-1.4L8 12.6l7.3-7.3a1 1 0 0 1 1.4 0Z" clip-rule="evenodd" /></svg>
                    {{ __('profile.password.updated') }}
                </p>
            @endif
        </div>
    </form>
</section>
