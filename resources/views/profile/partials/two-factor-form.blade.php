{{-- Two-step verification by email (staff/admin accounts only; edit.blade.php checks canAccessAdmin). --}}
@php($twoFactorPending = \App\Support\TwoFactor::pending('enable'))
<section id="two-factor" data-account-section class="card scroll-mt-28 p-6 sm:p-8" aria-labelledby="two-factor-title">
    <header class="mb-6 flex flex-wrap items-start justify-between gap-3">
        <div>
            <h2 id="two-factor-title" class="font-heading text-2xl text-primary-800">{{ __('two_factor.settings.title') }}</h2>
            <p class="mt-1 max-w-xl text-sm text-primary-800/60">{{ __('two_factor.settings.subtitle') }}</p>
        </div>
        @if ($user->usesTwoFactor())
            <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">
                <span class="h-1.5 w-1.5 rounded-full bg-emerald-600" aria-hidden="true"></span>
                {{ __('two_factor.settings.on_since', ['date' => $user->two_factor_enabled_at->translatedFormat('j F Y')]) }}
            </span>
        @else
            <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-800">
                <span class="h-1.5 w-1.5 rounded-full bg-amber-600" aria-hidden="true"></span>
                {{ __('two_factor.settings.off') }}
            </span>
        @endif
    </header>

    @if (session('two_factor_status'))
        <x-auth-session-status class="mb-5" :status="session('two_factor_status')" />
    @endif

    @if ($user->usesTwoFactor())
        <form method="POST" action="{{ r('two-factor.disable') }}" class="flex flex-wrap items-end gap-3">
            @csrf
            @method('DELETE')
            <div class="min-w-[14rem] flex-1">
                <x-input-label for="two_factor_password" :value="__('two_factor.settings.password_to_disable')" />
                <x-text-input id="two_factor_password" name="password" type="password" toggle autocomplete="current-password" required />
            </div>
            <button type="submit" class="btn border border-red-200 text-red-700 hover:bg-red-50">{{ __('two_factor.settings.disable') }}</button>
        </form>
        <x-input-error :messages="$errors->twoFactor->get('password')" />
    @elseif ($twoFactorPending && (int) $twoFactorPending['user_id'] === $user->id)
        <p class="mb-4 text-sm text-primary-800/80">{{ __('two_factor.settings.enter_code', ['email' => $user->email]) }}</p>
        <form method="POST" action="{{ r('two-factor.confirm') }}" class="flex flex-wrap items-end gap-3">
            @csrf
            <div>
                <x-input-label for="two_factor_code" :value="__('two_factor.challenge.code_label')" />
                <x-text-input id="two_factor_code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="7" required dir="ltr" class="!w-44 text-center text-lg tracking-[0.3em]" />
            </div>
            <button type="submit" class="btn-primary">{{ __('two_factor.settings.confirm') }}</button>
        </form>
        <div class="mt-4 flex flex-wrap gap-5 text-sm">
            <form method="POST" action="{{ r('two-factor.start') }}">@csrf<button type="submit" class="rounded font-medium text-primary-800/70 underline decoration-accent-400/60 underline-offset-4 hover:text-accent-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-accent-400/60">{{ __('two_factor.challenge.resend') }}</button></form>
            <form method="POST" action="{{ r('two-factor.cancel') }}">@csrf<button type="submit" class="rounded font-medium text-primary-800/70 hover:text-accent-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-accent-400/60">{{ __('two_factor.settings.cancel') }}</button></form>
        </div>
        <x-input-error :messages="$errors->twoFactor->get('code')" />
    @else
        <p class="mb-5 text-sm text-primary-800/80">{{ __('two_factor.settings.explain', ['email' => $user->email]) }}</p>
        <form method="POST" action="{{ r('two-factor.start') }}">
            @csrf
            <button type="submit" class="btn-primary">{{ __('two_factor.settings.enable') }}</button>
        </form>
        <x-input-error :messages="$errors->twoFactor->get('code')" />
    @endif
</section>
