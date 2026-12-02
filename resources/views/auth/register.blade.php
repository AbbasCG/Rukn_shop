<x-guest-layout wide>
    @php
        $optionalFields = ['phone', 'address', 'postal_code', 'city', 'country'];
        $hasOptionalErrors = $errors->hasAny($optionalFields);
        $hasOptionalInput = collect($optionalFields)->contains(fn ($field) => filled(old($field)));
        $showOptionalDetails = $hasOptionalErrors || $hasOptionalInput;
    @endphp

    @include('auth.partials.heading', [
        'eyebrow' => __('auth.ui.eyebrow_new'),
        'title' => __('auth.register.title'),
        'subtitle' => __('auth.register.subtitle'),
    ])

    <form method="POST" action="{{ r('register') }}" class="space-y-8">
        @csrf

        {{-- Your details --}}
        <fieldset>
            <legend class="mb-4 text-sm font-semibold text-primary-800">{{ __('auth.ui.section_details') }}</legend>
            <p class="-mt-3 mb-4 text-xs text-primary-800/55">{{ __('auth.ui.required_note') }}</p>

            <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                <div>
                    <x-input-label for="name" :value="__('auth.register.name_label')" required />
                    <x-text-input
                        id="name"
                        type="text"
                        name="name"
                        :value="old('name')"
                        required
                        autofocus
                        autocomplete="name"
                        placeholder="{{ __('auth.register.name_placeholder') }}" />
                    <x-input-error :messages="$errors->get('name')" />
                </div>

                <div>
                    <x-input-label for="email" :value="__('auth.register.email_label')" required />
                    <x-text-input
                        id="email"
                        type="email"
                        name="email"
                        :value="old('email')"
                        required
                        autocomplete="username"
                        dir="ltr"
                        class="rtl:text-end"
                        placeholder="{{ __('auth.register.email_placeholder') }}" />
                    <x-input-error :messages="$errors->get('email')" />
                </div>
            </div>
        </fieldset>

        {{-- Password --}}
        <fieldset>
            <legend class="mb-4 text-sm font-semibold text-primary-800">{{ __('auth.ui.section_password') }}</legend>

            <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                <div>
                    <x-input-label for="password" :value="__('auth.register.password_label')" required />
                    <x-text-input
                        id="password"
                        type="password"
                        name="password"
                        toggle
                        required
                        autocomplete="new-password"
                        aria-describedby="password-hint"
                        placeholder="{{ __('auth.register.password_placeholder') }}" />
                    <x-input-error :messages="$errors->get('password')" />
                </div>

                <div>
                    <x-input-label for="password_confirmation" :value="__('auth.register.confirm_label')" required />
                    <x-text-input
                        id="password_confirmation"
                        type="password"
                        name="password_confirmation"
                        toggle
                        required
                        autocomplete="new-password"
                        placeholder="{{ __('auth.register.password_placeholder') }}" />
                    <x-input-error :messages="$errors->get('password_confirmation')" />
                </div>
            </div>
            <p id="password-hint" class="mt-3 text-xs text-primary-800/55">{{ __('auth.register.password_hint') }}</p>
        </fieldset>

        {{-- Optional details (collapsible) --}}
        <div x-data="{ showExtra: @js($showOptionalDetails) }" class="overflow-hidden rounded-3xl border border-primary-800/10 bg-sand-50/70">
            <button
                type="button"
                @click="showExtra = !showExtra"
                class="flex w-full items-center justify-between gap-4 px-5 py-4 text-start text-sm font-semibold text-primary-800 transition hover:bg-sand-100/70 focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-accent-400/60"
                aria-controls="register-extra"
                :aria-expanded="showExtra.toString()">
                <span class="flex items-center gap-3">
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-white text-oud-500 shadow-soft" aria-hidden="true">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21Z" /><circle cx="12" cy="9.5" r="2.5" /></svg>
                    </span>
                    {{ __('auth.register.add_more_details') }}
                </span>
                <svg class="h-4 w-4 shrink-0 transition-transform duration-300" :class="showExtra ? 'rotate-180' : ''" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.51a.75.75 0 01-1.08 0l-4.25-4.51a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                </svg>
            </button>

            <div
                id="register-extra"
                x-show="showExtra"
                @unless ($showOptionalDetails) style="display: none;" @endunless
                x-transition:enter="transition ease-out duration-300"
                x-transition:enter-start="opacity-0 -translate-y-1"
                x-transition:enter-end="opacity-100 translate-y-0"
                x-transition:leave="transition ease-in duration-200"
                x-transition:leave-start="opacity-100 translate-y-0"
                x-transition:leave-end="opacity-0 -translate-y-1"
                class="border-t border-primary-800/10 p-5">

                <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                    <div>
                        <x-input-label for="phone" :value="__('auth.register.phone_label')" />
                        <x-text-input
                            id="phone"
                            type="tel"
                            name="phone"
                            :value="old('phone')"
                            autocomplete="tel"
                            dir="ltr"
                            class="rtl:text-end"
                            placeholder="{{ __('auth.register.phone_placeholder') }}" />
                        <x-input-error :messages="$errors->get('phone')" />
                    </div>

                    <div>
                        <x-input-label for="city" :value="__('auth.register.city_label')" />
                        <x-text-input
                            id="city"
                            type="text"
                            name="city"
                            :value="old('city')"
                            autocomplete="address-level2"
                            placeholder="{{ __('auth.register.city_placeholder') }}" />
                        <x-input-error :messages="$errors->get('city')" />
                    </div>

                    <div class="md:col-span-2">
                        <x-input-label for="address" :value="__('auth.register.address_label')" />
                        <x-text-input
                            id="address"
                            type="text"
                            name="address"
                            :value="old('address')"
                            autocomplete="street-address"
                            placeholder="{{ __('auth.register.address_placeholder') }}" />
                        <x-input-error :messages="$errors->get('address')" />
                    </div>

                    <div>
                        <x-input-label for="postal_code" :value="__('auth.register.postal_code_label')" />
                        <x-text-input
                            id="postal_code"
                            type="text"
                            name="postal_code"
                            :value="old('postal_code')"
                            autocomplete="postal-code"
                            placeholder="{{ __('auth.register.postal_code_placeholder') }}" />
                        <x-input-error :messages="$errors->get('postal_code')" />
                    </div>

                    <div>
                        <x-input-label for="country" :value="__('auth.register.country_label')" />
                        <x-text-input
                            id="country"
                            type="text"
                            name="country"
                            :value="old('country')"
                            autocomplete="country-name"
                            placeholder="{{ __('auth.register.country_placeholder') }}" />
                        <x-input-error :messages="$errors->get('country')" />
                    </div>
                </div>
            </div>
        </div>

        {{-- Terms agreement --}}
        <div class="flex items-start gap-3">
            <input
                type="checkbox"
                id="terms"
                name="terms"
                value="1"
                required
                @checked(old('terms'))
                class="mt-0.5 h-5 w-5 shrink-0 cursor-pointer rounded-md border-primary-800/20 text-accent-400 focus:ring-accent-400/40" />
            <label for="terms" class="cursor-pointer text-sm leading-relaxed text-primary-800/75">
                {{ __('auth.register.terms_prefix') }}
                <a href="{{ r('terms-of-service') }}" target="_blank" rel="noopener" class="font-semibold text-primary-800 underline decoration-accent-400/60 underline-offset-4 transition hover:text-accent-500">{{ __('auth.register.terms_of_service') }}</a>
                {{ __('auth.register.and') }}
                <a href="{{ r('privacy-policy') }}" target="_blank" rel="noopener" class="font-semibold text-primary-800 underline decoration-accent-400/60 underline-offset-4 transition hover:text-accent-500">{{ __('auth.register.privacy_policy') }}</a>
            </label>
        </div>
        <x-input-error :messages="$errors->get('terms')" class="-mt-2" />

        <button type="submit" class="btn-primary btn-shine w-full">
            {{ __('auth.register.submit') }}
            <svg class="h-4 w-4 rtl:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6" /></svg>
        </button>
    </form>

    <p class="mt-8 border-t border-primary-800/10 pt-6 text-center text-sm text-primary-800/70">
        {{ __('auth.register.have_account') }}
        <a href="{{ r('login') }}" class="font-semibold text-primary-800 underline decoration-accent-400/60 underline-offset-4 transition hover:text-accent-500">{{ __('auth.register.sign_in') }}</a>
    </p>
</x-guest-layout>
