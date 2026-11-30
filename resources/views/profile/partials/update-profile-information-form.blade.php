{{-- Personal details, address and preferences: one form, three cards. --}}
<form method="post" action="{{ r('profile.update') }}" enctype="multipart/form-data" class="space-y-6">
    @csrf
    @method('patch')

    {{-- Personal details --}}
    <section id="personal" data-account-section class="card scroll-mt-28 p-6 sm:p-8" aria-labelledby="personal-title">
        <header class="mb-6">
            <h2 id="personal-title" class="font-heading text-2xl text-primary-800">{{ __('profile.nav.personal') }}</h2>
            <p class="mt-1 text-sm text-primary-800/60">{{ __('profile.sections.personal_text') }}</p>
        </header>

        {{-- Avatar with live preview of a newly chosen file --}}
        <div class="mb-8 flex flex-col gap-5 sm:flex-row sm:items-center"
            x-data="{ preview: null, pick(e) { const f = e.target.files[0]; this.preview = f ? URL.createObjectURL(f) : null } }">
            <div class="relative h-24 w-24 shrink-0">
                <div class="absolute -inset-1.5 rounded-full border border-oud-300/60" aria-hidden="true"></div>
                <div class="relative flex h-full w-full items-center justify-center overflow-hidden rounded-full bg-sand-200 font-heading text-3xl text-primary-800">
                    @if ($user->avatar)
                        <img src="{{ $user->avatarUrl() }}" alt="{{ __('profile.avatar_alt', ['name' => $user->name]) }}" class="h-full w-full object-cover" x-show="! preview">
                    @else
                        <span x-show="! preview" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                    @endif
                    <img x-cloak x-show="preview" :src="preview" alt="" class="absolute inset-0 h-full w-full object-cover">
                </div>
            </div>
            <div class="space-y-2">
                <label class="btn-secondary btn-sm cursor-pointer focus-within:ring-2 focus-within:ring-accent-400/60 focus-within:ring-offset-2">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M4 8.5A2.5 2.5 0 0 1 6.5 6h1.7l1.3-2h5l1.3 2h1.7A2.5 2.5 0 0 1 20 8.5v9A2.5 2.5 0 0 1 17.5 20h-11A2.5 2.5 0 0 1 4 17.5z" /><circle cx="12" cy="12.5" r="3.5" />
                    </svg>
                    {{ __('profile.avatar.button') }}
                    <input type="file" name="avatar" accept="image/*" class="sr-only" x-on:change="pick($event)">
                </label>
                <p class="text-xs text-primary-800/55">{{ __('profile.avatar.label') }}</p>
                <p x-cloak x-show="preview" class="text-xs font-medium text-accent-500" role="status">{{ __('profile.avatar_preview') }}</p>
                <x-input-error :messages="$errors->get('avatar')" />
            </div>
        </div>

        <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
            <div>
                <x-input-label for="name" :value="__('profile.labels.full_name')" required />
                <x-text-input id="name" name="name" type="text" :value="old('name', $user->name)" required autocomplete="name" placeholder="{{ __('profile.placeholders.full_name') }}" />
                <x-input-error :messages="$errors->get('name')" />
            </div>
            <div>
                <x-input-label for="email" :value="__('profile.labels.email_address')" required />
                <x-text-input id="email" name="email" type="email" :value="old('email', $user->email)" required autocomplete="email" dir="ltr" class="rtl:text-end" placeholder="{{ __('profile.placeholders.email_address') }}" />
                <x-input-error :messages="$errors->get('email')" />
            </div>
            <div>
                <x-input-label for="phone" :value="__('profile.labels.phone')" />
                <x-text-input id="phone" name="phone" type="text" :value="old('phone', $user->phone)" autocomplete="tel" dir="ltr" class="rtl:text-end" placeholder="{{ __('profile.placeholders.phone') }}" />
                <x-input-error :messages="$errors->get('phone')" />
            </div>
            <div>
                <x-input-label for="customer_type" :value="__('profile.labels.customer_type')" />
                <select id="customer_type" name="customer_type" class="field">
                    <option value="" @selected(old('customer_type', $user->customer_type) === null)>{{ __('profile.options.select_type') }}</option>
                    <option value="personal" @selected(old('customer_type', $user->customer_type) === 'personal')>{{ __('profile.options.personal') }}</option>
                    <option value="business" @selected(old('customer_type', $user->customer_type) === 'business')>{{ __('profile.options.business') }}</option>
                </select>
                <x-input-error :messages="$errors->get('customer_type')" />
            </div>
        </div>
    </section>

    {{-- Address --}}
    <section id="address" data-account-section class="card scroll-mt-28 p-6 sm:p-8" aria-labelledby="address-title">
        <header class="mb-6">
            <h2 id="address-title" class="font-heading text-2xl text-primary-800">{{ __('profile.sections.address_title') }}</h2>
            <p class="mt-1 text-sm text-primary-800/60">{{ __('profile.sections.address_text') }}</p>
        </header>

        <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
            <div class="md:col-span-2">
                <x-input-label for="address_line1" :value="__('profile.labels.address_line_1')" />
                <x-text-input id="address_line1" name="address_line1" type="text" :value="old('address_line1', $user->address_line1 ?? $user->address)" autocomplete="address-line1" placeholder="{{ __('profile.placeholders.address_line_1') }}" />
                <x-input-error :messages="$errors->get('address_line1')" />
            </div>
            <div class="md:col-span-2">
                <x-input-label for="address_line2" :value="__('profile.labels.address_line_2')" />
                <x-text-input id="address_line2" name="address_line2" type="text" :value="old('address_line2', $user->address_line2)" autocomplete="address-line2" placeholder="{{ __('profile.placeholders.address_line_2') }}" />
                <x-input-error :messages="$errors->get('address_line2')" />
            </div>
            <div>
                <x-input-label for="postal_code" :value="__('profile.labels.postal_code')" />
                <x-text-input id="postal_code" name="postal_code" type="text" :value="old('postal_code', $user->postal_code)" autocomplete="postal-code" placeholder="{{ __('profile.placeholders.postal_code') }}" />
                <x-input-error :messages="$errors->get('postal_code')" />
            </div>
            <div>
                <x-input-label for="city" :value="__('profile.labels.city')" />
                <x-text-input id="city" name="city" type="text" :value="old('city', $user->city)" autocomplete="address-level2" placeholder="{{ __('profile.placeholders.city') }}" />
                <x-input-error :messages="$errors->get('city')" />
            </div>
            <div class="md:col-span-2">
                <x-input-label for="country" :value="__('profile.labels.country')" />
                <x-text-input id="country" name="country" type="text" :value="old('country', $user->country)" autocomplete="country-name" placeholder="{{ __('profile.placeholders.country') }}" />
                <x-input-error :messages="$errors->get('country')" />
            </div>
        </div>
    </section>

    {{-- Preferences --}}
    <section id="preferences" data-account-section class="card scroll-mt-28 p-6 sm:p-8" aria-labelledby="preferences-title">
        <header class="mb-6">
            <h2 id="preferences-title" class="font-heading text-2xl text-primary-800">{{ __('profile.preferences.title') }}</h2>
            <p class="mt-1 text-sm text-primary-800/60">{{ __('profile.sections.preferences_text') }}</p>
        </header>

        <div class="divide-y divide-primary-800/5 rounded-3xl border border-primary-800/10 bg-sand-50/60">
            <label for="newsletter_opt_in" class="flex cursor-pointer items-center justify-between gap-4 px-5 py-4">
                <span class="text-sm text-primary-800/85">{{ __('profile.preferences.newsletter') }}</span>
                <input type="checkbox" id="newsletter_opt_in" name="newsletter_opt_in" value="1" @checked(old('newsletter_opt_in', $user->newsletter_opt_in)) class="h-5 w-5 shrink-0 cursor-pointer rounded-md border-primary-800/20 text-accent-400 focus:ring-accent-400/40">
            </label>
            <label for="cart_reminders" class="flex cursor-pointer items-center justify-between gap-4 px-5 py-4">
                <span class="text-sm text-primary-800/85">{{ __('cart_reminders.profile_label') }}</span>
                <input type="checkbox" id="cart_reminders" name="cart_reminders" value="1" @checked(old('cart_reminders', $user->cart_reminders)) class="h-5 w-5 shrink-0 cursor-pointer rounded-md border-primary-800/20 text-accent-400 focus:ring-accent-400/40">
            </label>
        </div>
        <x-input-error :messages="$errors->get('newsletter_opt_in')" />
    </section>

    {{-- Save bar: stays in reach while scrolling through the form --}}
    <div class="sticky bottom-4 z-20 flex flex-wrap items-center gap-3 rounded-full border border-primary-800/5 bg-white/90 p-2 shadow-lift backdrop-blur">
        <button type="submit" class="btn-primary btn-shine">{{ __('profile.actions.save_changes') }}</button>
        <a href="{{ r('profile.edit') }}" class="btn-ghost">{{ __('profile.actions.cancel') }}</a>
    </div>
</form>
