<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}" style="scrollbar-gutter: stable;">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#FBF8F3">
    {{-- Lets the CSS hide [data-reveal] content before first paint (only when JS runs). --}}
    <script>document.documentElement.classList.add('js')</script>

    @include('layouts.partials.seo')
    @stack('structured-data')

    <!-- Fonts -->
    @include('layouts.partials.fonts')
    <!-- Favicon -->
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/favicon.svg') }}">

    <!-- Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('layouts.partials.arabic-fonts')
</head>

<body class="font-sans antialiased bg-sand-50 text-primary-800">
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:start-4 focus:top-4 focus:z-[70] focus:rounded-full focus:bg-primary-800 focus:px-5 focus:py-3 focus:text-sm focus:text-white">{{ __('ui.skip_to_content') }}</a>
    <div class="scroll-progress" aria-hidden="true"></div>
    @include('layouts.partials.toasts')

    <div class="flex min-h-screen flex-col">
        @include('layouts.navigation')

        <main id="main" class="flex-1">
            {{ $slot }}
        </main>
        <!-- Page Footer -->
        @include('layouts.footer')

    </div>

    @include('layouts.partials.assistant')
    @include('layouts.partials.issue-reporter')

</body>

</html>
