{{--
    Shared layout for error pages. Deliberately self-contained: a 404 for an
    unknown URL is rendered before the session and SetLocale middleware run,
    and a 500 may come from a broken view, so nothing here may rely on the
    session, CSRF token, the current user, components or the app layout.
    Only the stylesheet is loaded (no JavaScript); the stars are plain SVG/CSS.
    Expects: $code, and optionally $showShop / $showContact (kept for callers;
    the shop and contact links are shown on every page except maintenance).
--}}
@php
    $supported = config('app.supported_locales', ['nl', 'en', 'ar']);
    $segment = request()->segment(1);
    $locale = in_array($segment, $supported, true)
        ? $segment
        : (in_array(app()->getLocale(), $supported, true) ? app()->getLocale() : 'nl');
    app()->setLocale($locale);
    $isRtl = $locale === 'ar';
    $maintenance = (int) $code === 503;
    $canGoBack = in_array((int) $code, [419, 429], true);
    $star = 'M12 1l3.2 7.8L23 12l-7.8 3.2L12 23l-3.2-7.8L1 12l7.8-3.2z';
    // Decorative floating stars: [inset-inline-start %, top %, size px, delay s, colour class]
    $floating = [
        [8, 18, 18, 0, 'text-oud-400'], [18, 72, 12, 1.2, 'text-accent-300'], [30, 10, 10, 2.1, 'text-oud-300'],
        [72, 14, 14, 0.6, 'text-accent-300'], [86, 30, 22, 1.8, 'text-oud-400'], [80, 78, 12, 0.3, 'text-oud-300'],
        [58, 86, 9, 2.6, 'text-accent-300'], [44, 22, 8, 1.5, 'text-oud-500'],
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="#FBF8F3">
    <title>{{ __("errors.$code.title") }} – {{ __('seo.site_name') }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/favicon.svg') }}">
    @include('layouts.partials.fonts')
    @vite(['resources/css/app.css'])
    @include('layouts.partials.arabic-fonts')
</head>
<body class="font-sans antialiased bg-sand-50 text-primary-800">
    <main class="relative isolate flex min-h-screen flex-col items-center justify-center overflow-hidden px-4 py-16 text-center">
        {{-- Decoration --}}
        <div class="absolute inset-0 -z-10 bg-gradient-to-b from-sand-100 via-sand-50 to-sand-100" aria-hidden="true"></div>
        <div class="absolute inset-0 -z-10 pattern-star opacity-60" aria-hidden="true"></div>
        <div class="absolute left-1/2 top-1/2 -z-10 h-[32rem] w-[32rem] -translate-x-1/2 -translate-y-1/2 rounded-full bg-oud-300/25 blur-3xl" aria-hidden="true"></div>
        <div class="absolute inset-0 -z-10" aria-hidden="true">
            @foreach ($floating as [$x, $y, $size, $delay, $colour])
                <svg class="absolute animate-float {{ $colour }}" style="inset-inline-start: {{ $x }}%; top: {{ $y }}%; width: {{ $size }}px; height: {{ $size }}px; animation-delay: {{ $delay }}s" viewBox="0 0 24 24" fill="currentColor"><path d="{{ $star }}"/></svg>
            @endforeach
        </div>

        <a href="{{ url('/' . $locale) }}" class="mb-10" aria-label="{{ __('seo.site_name') }}">
            <img src="{{ asset('images/dark-logo.svg') }}" alt="{{ __('seo.site_name') }}" class="h-11 w-auto">
        </a>

        {{-- Big numeral; a zero becomes a slowly turning eight-point star --}}
        <div class="flex items-center justify-center gap-1 font-heading leading-none text-[7.5rem] sm:text-[10rem] md:text-[13rem]" dir="ltr" aria-hidden="true">
            @foreach (str_split((string) $code) as $digit)
                @if ($digit === '0')
                    <svg class="h-[0.78em] w-[0.78em] animate-spin-slow text-accent-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.1" stroke-linejoin="round">
                        <path d="{{ $star }}" fill="currentColor" fill-opacity="0.12"/>
                        <rect x="6" y="6" width="12" height="12" transform="rotate(45 12 12)"/>
                        <circle cx="12" cy="12" r="2.2" fill="currentColor"/>
                    </svg>
                @else
                    <span class="text-gradient">{{ $digit }}</span>
                @endif
            @endforeach
        </div>

        <p class="mt-6 text-xs font-semibold uppercase tracking-[0.22em] text-accent-500 rtl:tracking-normal rtl:text-sm">{{ __('errors.code', ['code' => $code]) }}</p>
        <h1 class="mt-3 font-heading text-3xl text-primary-800 md:text-5xl">{{ __("errors.$code.title") }}</h1>
        <p class="mt-4 max-w-md text-lg leading-relaxed text-primary-800/70">{{ __("errors.$code.message") }}</p>

        <div class="mt-10 flex flex-wrap items-center justify-center gap-3">
            @if ($canGoBack)
                <button type="button" onclick="history.back()" class="btn-primary">{{ __('errors.back') }}</button>
                <a href="{{ url('/' . $locale) }}" class="btn-secondary">{{ __('errors.home') }}</a>
            @else
                <a href="{{ url('/' . $locale) }}" class="btn-primary">{{ __('errors.home') }}</a>
            @endif
            @unless ($maintenance)
                <a href="{{ url('/' . $locale . '/products') }}" class="{{ ($showShop ?? false) ? 'btn-accent' : 'btn-secondary' }}">{{ __('errors.shop') }}</a>
                <a href="{{ url('/' . $locale . '/contact') }}" class="btn-ghost">{{ __('errors.contact') }}</a>
            @endunless
        </div>

        @if ((int) $code === 404)
            <p class="mt-12 max-w-sm text-sm text-primary-800/55">{{ __('errors.404.hint') }}</p>
        @endif
    </main>
</body>
</html>
