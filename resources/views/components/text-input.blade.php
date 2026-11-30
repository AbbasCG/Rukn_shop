@props(['disabled' => false, 'toggle' => false])

{{--
    Text field in the storefront "field" look.
    <x-text-input type="password" toggle /> adds a show/hide button (Alpine).
--}}
@if ($toggle)
    <div class="relative" x-data="{ reveal: false }">
        <input @disabled($disabled) {{ $attributes->merge(['class' => 'field pe-12']) }} x-bind:type="reveal ? 'text' : 'password'">
        <button type="button"
            class="absolute inset-y-0 end-0 flex w-12 items-center justify-center rounded-e-2xl text-primary-800/45 transition hover:text-primary-800 focus:outline-none focus-visible:text-accent-500 focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-accent-400/50"
            x-on:click="reveal = ! reveal"
            aria-label="{{ __('auth.ui.show_password') }}"
            x-bind:aria-label="reveal ? @js(__('auth.ui.hide_password')) : @js(__('auth.ui.show_password'))"
            x-bind:aria-pressed="reveal.toString()">
            <svg x-show="! reveal" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12Z" />
                <circle cx="12" cy="12" r="3" />
            </svg>
            <svg x-show="reveal" x-cloak class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M3 3l18 18" />
                <path d="M10.6 5.6A9.6 9.6 0 0 1 12 5.5c6 0 9.5 6.5 9.5 6.5a17 17 0 0 1-3.2 3.9M6.4 7.4C3.9 9.1 2.5 12 2.5 12S6 18.5 12 18.5c1.6 0 3-.4 4.2-1" />
                <path d="M9.9 9.9a3 3 0 0 0 4.2 4.2" />
            </svg>
        </button>
    </div>
@else
    <input @disabled($disabled) {{ $attributes->merge(['class' => 'field']) }}>
@endif
