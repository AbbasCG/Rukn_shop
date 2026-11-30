<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}" style="scrollbar-gutter: stable;">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#FBF8F3">
    {{-- Lets the CSS hide [data-reveal] content before first paint (only when JS runs). --}}
    <script>document.documentElement.classList.add('js')</script>

    @include('layouts.partials.seo', ['noindex' => true, 'title' => __('seo.auth_title')])

    <!-- Fonts -->
    @include('layouts.partials.fonts')
    <!-- Favicon -->
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/favicon.svg') }}">

    <!-- Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('layouts.partials.arabic-fonts')
</head>

@php
    // <x-guest-layout wide> gives long forms (register) a wider form column.
    $wide = (bool) $attributes->get('wide', false);
    $returnDays = (int) config('shop.returns.days', 14);
    $onlinePayments = \App\Support\Payments::onlineEnabled();

    // Short, factual brand lines for the side panel (no invented numbers).
    $brandLines = [
        ['title' => __('auth.ui.benefit_orders_title'), 'text' => __('auth.ui.benefit_orders_text')],
        ['title' => __('auth.ui.benefit_wishlist_title'), 'text' => __('auth.ui.benefit_wishlist_text')],
        ['title' => __('ui.trust.shipping_title'), 'text' => __('ui.trust.shipping_text')],
        ['title' => __('ui.trust.returns_title'), 'text' => __('ui.trust.returns_text', ['days' => $returnDays])],
        ['title' => __('ui.trust.secure_title'), 'text' => $onlinePayments ? __('ui.trust.secure_text') : __('ui.announcement.secure_cod')],
        ['title' => __('ui.trust.support_title'), 'text' => __('ui.trust.support_text')],
    ];
@endphp

<body class="font-sans antialiased bg-sand-50 text-primary-800">
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:start-4 focus:top-4 focus:z-[70] focus:rounded-full focus:bg-primary-800 focus:px-5 focus:py-3 focus:text-sm focus:text-white">{{ __('ui.skip_to_content') }}</a>
    <div class="scroll-progress" aria-hidden="true"></div>
    @include('layouts.partials.toasts')

    <div class="flex min-h-screen flex-col">
        @include('layouts.navigation')

        <main id="main" class="relative flex-1 overflow-hidden">
            {{-- Soft decorative wash behind the form --}}
            <div class="pointer-events-none absolute inset-0 -z-10" aria-hidden="true">
                <div class="absolute -top-40 start-[-10rem] h-[28rem] w-[28rem] rounded-full bg-sand-200/60 blur-3xl"></div>
                <div class="absolute bottom-0 end-1/3 h-72 w-72 rounded-full bg-oud-300/20 blur-3xl"></div>
            </div>

            <div class="container-x py-6 sm:py-10 lg:py-14">
                <div class="grid items-stretch gap-6 lg:grid-cols-2 lg:gap-10 xl:gap-16">

                    {{-- Mobile / tablet: slim brand header --}}
                    <div class="relative isolate overflow-hidden rounded-4xl bg-primary-800 px-6 py-5 text-primary-50 lg:hidden" aria-hidden="true">
                        <div class="absolute inset-0 -z-10 bg-gradient-to-br from-primary-900 via-primary-800 to-accent-900/50"></div>
                        <div class="absolute inset-0 -z-10 pattern-star opacity-60"></div>
                        <div class="flex items-center gap-4">
                            <div class="h-14 w-11 shrink-0 overflow-hidden arch-mask ring-1 ring-oud-300/40">
                                <img src="{{ asset('images/banner.jpg') }}" alt="" class="h-full w-full object-cover" loading="lazy" decoding="async">
                            </div>
                            <div class="min-w-0">
                                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-oud-300 rtl:tracking-normal">{{ __('auth.ui.panel_eyebrow') }}</p>
                                <p class="mt-1 truncate font-heading text-lg text-white">{{ __('auth.ui.panel_title') }}</p>
                            </div>
                        </div>
                    </div>

                    {{-- Form column --}}
                    <div class="flex items-center justify-center lg:py-6">
                        <div class="w-full {{ $wide ? 'max-w-2xl' : 'max-w-lg' }}" data-reveal="up">
                            <div class="card relative px-6 py-8 sm:px-10 sm:py-10">
                                {{ $slot }}
                            </div>

                            <p class="mt-6 flex items-center justify-center gap-2 text-center text-xs text-primary-800/60">
                                <svg class="h-4 w-4 shrink-0 text-oud-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                                    <rect x="5" y="10.5" width="14" height="10" rx="2.5" />
                                    <path d="M8.5 10.5V7.75a3.5 3.5 0 0 1 7 0v2.75" stroke-linecap="round" />
                                </svg>
                                <span>{{ __('auth.ui.reassurance') }}</span>
                            </p>
                        </div>
                    </div>

                    {{-- Desktop: brand panel --}}
                    <aside class="relative isolate hidden overflow-hidden rounded-5xl bg-primary-800 text-primary-50 shadow-lift lg:block lg:min-h-[640px]"
                        aria-label="{{ __('auth.ui.benefits_label') }}">
                        {{-- Static fallback first, the 3D silk on top when WebGL is available --}}
                        <div class="absolute inset-0 -z-10 bg-gradient-to-br from-primary-900 via-primary-800 to-accent-900/60" aria-hidden="true"></div>
                        <div class="absolute inset-0 -z-10 pattern-star opacity-50" aria-hidden="true"></div>
                        <div class="absolute inset-0 -z-10 opacity-70" aria-hidden="true">
                            <div data-3d-scene="silk" data-3d-theme="dark" class="h-full w-full"></div>
                        </div>
                        <div class="grain" aria-hidden="true"></div>

                        <div class="flex h-full flex-col justify-between gap-10 p-10 xl:p-14">
                            <div class="flex items-start justify-between gap-6">
                                <p class="eyebrow text-oud-300">{{ __('auth.ui.panel_eyebrow') }}</p>
                                <svg class="h-10 w-10 shrink-0 text-oud-400/70 animate-spin-slow" viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="1.2" aria-hidden="true">
                                    <path d="M24 3l5.6 15.4L45 24l-15.4 5.6L24 45l-5.6-15.4L3 24l15.4-5.6z" />
                                    <rect x="13" y="13" width="22" height="22" transform="rotate(45 24 24)" />
                                </svg>
                            </div>

                            {{-- Arched photo with charcoal overlay --}}
                            <div class="relative mx-auto w-full max-w-[17rem] xl:max-w-[19rem]" data-parallax="0.06">
                                <div class="absolute -inset-3 arch-mask border border-oud-300/30" aria-hidden="true"></div>
                                <div class="relative aspect-[3/4] overflow-hidden arch-mask">
                                    <img src="{{ asset('images/banner.jpg') }}" alt="{{ __('auth.ui.panel_image_alt') }}" class="h-full w-full object-cover" loading="lazy" decoding="async">
                                    <div class="absolute inset-0 bg-gradient-to-t from-primary-900/80 via-primary-900/25 to-primary-900/10" aria-hidden="true"></div>
                                </div>
                            </div>

                            <div class="space-y-6">
                                <h2 class="font-heading text-display-md text-white">{{ __('auth.ui.panel_title') }}</h2>
                                <p class="max-w-md text-base leading-relaxed text-primary-50/75">{{ __('auth.ui.panel_text') }}</p>

                                {{-- Rotating benefit lines. All lines stay in the DOM so screen readers get the full list. --}}
                                <ul class="grid min-h-[4.5rem] border-t border-white/10 pt-6"
                                    x-data="{
                                        active: 0,
                                        total: {{ count($brandLines) }},
                                        init() {
                                            if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
                                            setInterval(() => { this.active = (this.active + 1) % this.total }, 3800);
                                        }
                                    }">
                                    @foreach ($brandLines as $i => $line)
                                        <li class="col-start-1 row-start-1 flex items-start gap-3 transition-all duration-700 ease-out-expo {{ $i === 0 ? '' : 'opacity-0 translate-y-2' }}"
                                            :class="active === {{ $i }} ? '!opacity-100 !translate-y-0' : '!opacity-0 !translate-y-2'">
                                            <svg class="mt-1 h-4 w-4 shrink-0 text-oud-300" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                                <path d="M12 2l2.6 7.4L22 12l-7.4 2.6L12 22l-2.6-7.4L2 12l7.4-2.6z" />
                                            </svg>
                                            <span>
                                                <span class="block font-semibold text-white">{{ $line['title'] }}</span>
                                                <span class="block text-sm text-primary-50/70">{{ $line['text'] }}</span>
                                            </span>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    </aside>
                </div>
            </div>
        </main>

        @include('layouts.footer')
    </div>
</body>
</html>
