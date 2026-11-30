@props(['currentLocale' => app()->getLocale()])

@php
    $locales = [
        'nl' => 'Nederlands',
        'ar' => 'العربية',
        'en' => 'English',
    ];
@endphp

<div class="relative" x-data="{ open: false }" @keydown.escape.window="open = false">
    <button
        type="button"
        @click="open = !open"
        :aria-expanded="open.toString()"
        aria-haspopup="true"
        class="inline-flex h-10 items-center gap-2 rounded-full px-3 text-primary-800 transition hover:bg-primary-800/5 focus:outline-none focus-visible:ring-2 focus-visible:ring-accent-400/60"
        title="{{ __('shop.language') }}"
    >
        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true">
            <circle cx="12" cy="12" r="9" />
            <path d="M3 12h18M12 3c2.5 2.6 3.8 5.6 3.8 9s-1.3 6.4-3.8 9c-2.5-2.6-3.8-5.6-3.8-9S9.5 5.6 12 3Z" />
        </svg>
        <span class="hidden text-sm font-medium sm:inline">{{ $locales[$currentLocale] ?? 'English' }}</span>
        <span class="sr-only sm:hidden">{{ __('shop.language') }}</span>
        <svg class="hidden h-4 w-4 transition-transform sm:inline" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
        </svg>
    </button>

    <div
        x-show="open"
        @click.outside="open = false"
        x-transition.origin.top
        class="absolute end-0 z-50 mt-2 w-48 rounded-2xl border border-primary-800/5 bg-white p-1.5 shadow-lift"
        style="display: none;"
    >
        @foreach ($locales as $code => $label)
            <a
                href="{{ localizePath($code) }}"
                hreflang="{{ $code }}"
                lang="{{ $code }}"
                @if ($currentLocale === $code) aria-current="true" @endif
                class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition {{ $currentLocale === $code ? 'bg-primary-800 font-semibold text-white' : 'text-primary-800 hover:bg-sand-100' }}"
            >
                <span class="inline-flex h-6 w-8 items-center justify-center rounded-md text-[11px] font-semibold uppercase {{ $currentLocale === $code ? 'bg-white/15' : 'bg-sand-100 text-primary-800/70' }}">{{ $code }}</span>
                <span>{{ $label }}</span>
                @if ($currentLocale === $code)
                    <svg class="ms-auto h-4 w-4" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                        <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                    </svg>
                @endif
            </a>
        @endforeach
    </div>
</div>
