@php
    $g = fn (string $key) => __("pages.bakhoor.$key");
    $steps = range(1, 5);
    $safety = range(1, 6);
    $star = 'M12 1l3.2 7.8L23 12l-7.8 3.2L12 23l-3.2-7.8L1 12l7.8-3.2z';
@endphp
<x-app-layout :title="$g('seo_title')" :description="$g('seo_description')">
    {{-- Hero with the 3D mabkhara --}}
    <section class="relative isolate overflow-hidden bg-primary-800 text-primary-50">
        <div class="absolute inset-0 -z-10 bg-gradient-to-br from-primary-900 via-primary-800 to-accent-900/50" aria-hidden="true"></div>
        <div class="absolute inset-0 -z-10 pattern-star opacity-30" aria-hidden="true"></div>
        <div class="grain" aria-hidden="true"></div>

        <div class="container-x grid items-center gap-6 py-16 md:grid-cols-2 md:py-20 lg:gap-12">
            <div class="max-w-xl space-y-6 text-start">
                <p class="eyebrow text-oud-300" data-reveal="up">{{ $g('eyebrow') }}</p>
                <h1 class="font-heading text-display-lg text-white" data-split>{{ $g('title') }}</h1>
                <p class="text-lg leading-relaxed text-primary-50/75" data-reveal="up" data-reveal-delay="200">{{ $g('intro') }}</p>
                <div class="flex flex-wrap gap-3 pt-2" data-reveal="up" data-reveal-delay="300">
                    <a href="#bakhoor-steps" class="btn-accent btn-shine" data-magnetic>{{ $g('hero_steps') }}</a>
                    <a href="{{ r('products.index') }}" class="btn-outline-light">{{ $g('hero_shop') }}</a>
                </div>
            </div>
            <div class="relative h-[360px] sm:h-[440px] md:h-[540px]" aria-hidden="true">
                {{-- Static fallback behind the WebGL scene --}}
                <div class="absolute inset-0 flex items-center justify-center">
                    <div class="h-64 w-64 rounded-full bg-oud-400/20 blur-3xl"></div>
                    <svg class="absolute h-56 w-56 animate-spin-slow text-oud-400/40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width=".4"><path d="{{ $star }}"/><rect x="6" y="6" width="12" height="12" transform="rotate(45 12 12)"/></svg>
                </div>
                <div class="absolute inset-0">
                    <div data-3d-scene="mabkhara" data-3d-theme="dark" class="h-full w-full"></div>
                </div>
            </div>
        </div>
    </section>

    {{-- What is bakhoor --}}
    <section class="section overflow-hidden">
        <div class="container-x grid items-center gap-12 md:grid-cols-2 lg:gap-20">
            <div class="space-y-5 text-start" data-reveal="start">
                <p class="eyebrow">{{ $g('what_eyebrow') }}</p>
                <h2 class="display-md">{{ $g('what_title') }}</h2>
                <p class="lead">{{ $g('what_lead') }}</p>
                <p class="leading-relaxed text-primary-800/75">{{ $g('what_text') }}</p>
            </div>
            <div class="relative" data-reveal="end">
                <div class="relative aspect-square overflow-hidden rounded-5xl bg-gradient-to-br from-sand-100 via-sand-200 to-oud-300/50 shadow-soft">
                    <div class="absolute inset-0 pattern-star" aria-hidden="true"></div>
                    {{-- Bakhoor pieces and a curl of smoke --}}
                    <svg class="absolute inset-0 m-auto h-4/5 w-4/5" viewBox="0 0 200 200" fill="none" aria-hidden="true" data-parallax="0.06">
                        <path d="M100 120c-14-18 14-28 0-48s12-30 4-46" stroke="#8B8072" stroke-opacity=".45" stroke-width="2" stroke-linecap="round"/>
                        <path d="M112 118c-10-14 10-22 0-36" stroke="#8B8072" stroke-opacity=".3" stroke-width="1.5" stroke-linecap="round"/>
                        <ellipse cx="100" cy="150" rx="62" ry="16" fill="#1F1D20" fill-opacity=".08"/>
                        <path d="M60 140l14-12 18 4 6 12-22 6z" fill="#6B5F4E"/>
                        <path d="M96 146l10-16 20-2 8 10-14 12z" fill="#4A3F30"/>
                        <path d="M124 150l16-10 14 6-4 10-18 2z" fill="#8C6D3F"/>
                        <path d="M78 156l12-6 10 6-8 6z" fill="#B08D57"/>
                    </svg>
                    <div class="grain" aria-hidden="true"></div>
                </div>
            </div>
        </div>
    </section>

    {{-- How an electric mabkhara works --}}
    <section class="section-tight relative overflow-hidden bg-sand-100">
        <div class="absolute inset-0 pattern-star opacity-50" aria-hidden="true"></div>
        <div class="container-x relative">
            <div class="mx-auto max-w-2xl space-y-4 text-center" data-reveal="up">
                <p class="eyebrow justify-center">{{ $g('how_eyebrow') }}</p>
                <h2 class="display-md">{{ $g('how_title') }}</h2>
                <p class="text-primary-800/70">{{ $g('how_text') }}</p>
            </div>
            <div class="mt-12 grid gap-6 md:grid-cols-3" data-reveal-stagger="90">
                @foreach ([
                    ['key' => 'heat', 'icon' => 'M12 3c2 3 5 5 5 9a5 5 0 01-10 0c0-2 1-3.5 2-4.5 0 2 1 3 2 3 0-3-1-5 1-7.5z'],
                    ['key' => 'flame', 'icon' => 'M4 4l16 16M9 4.5c1 2 3 3 3 5.5M7 13a5 5 0 008.6 3.5M17 12c0-1-.3-2-.8-2.8'],
                    ['key' => 'control', 'icon' => 'M12 3v4M12 17v4M3 12h4M17 12h4M12 9a3 3 0 100 6 3 3 0 000-6z'],
                ] as $feature)
                    <article class="card relative h-full overflow-hidden p-7 text-start" data-tilt data-tilt-max="6" data-reveal="up">
                        <span class="tilt-glare" aria-hidden="true"></span>
                        <span class="inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-primary-800 text-oud-300" data-tilt-depth style="--depth: 28px">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="{{ $feature['icon'] }}"/></svg>
                        </span>
                        <h3 class="mt-6 font-heading text-xl text-primary-800">{{ $g("how_{$feature['key']}_title") }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-primary-800/70">{{ $g("how_{$feature['key']}_text") }}</p>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Step by step --}}
    <section id="bakhoor-steps" class="section scroll-mt-24">
        <div class="container-x grid gap-12 lg:grid-cols-12 lg:gap-16">
            <div class="space-y-4 text-start lg:col-span-4" data-reveal="start">
                <div class="lg:sticky lg:top-28 space-y-4">
                    <p class="eyebrow">{{ $g('steps_eyebrow') }}</p>
                    <h2 class="display-md">{{ $g('steps_title') }}</h2>
                    <p class="text-primary-800/70">{{ $g('steps_text') }}</p>
                </div>
            </div>
            <ol class="relative space-y-6 lg:col-span-8" data-reveal-stagger="100">
                <span class="absolute bottom-8 start-7 top-8 w-px bg-gradient-to-b from-accent-400/60 via-oud-400/50 to-transparent" aria-hidden="true"></span>
                @foreach ($steps as $n)
                    <li class="relative flex gap-6" data-reveal="up">
                        <span class="relative z-10 inline-flex h-14 w-14 flex-shrink-0 items-center justify-center rounded-full bg-primary-800 font-heading text-xl text-oud-300 shadow-soft">{{ $n }}</span>
                        <div class="card flex-1 p-6 text-start">
                            <h3 class="font-heading text-xl text-primary-800">{{ $g("step_{$n}_title") }}</h3>
                            <p class="mt-2 leading-relaxed text-primary-800/75">{{ $g("step_{$n}_text") }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- Clothes, abayas and home --}}
    <section class="section-tight">
        <div class="container-x">
            <div class="mx-auto mb-12 max-w-2xl space-y-4 text-center" data-reveal="up">
                <p class="eyebrow justify-center">{{ $g('use_eyebrow') }}</p>
                <h2 class="display-md">{{ $g('use_title') }}</h2>
            </div>
            <div class="grid gap-6 md:grid-cols-2">
                @foreach (['clothes', 'home'] as $i => $use)
                    <article class="relative overflow-hidden rounded-5xl {{ $i === 0 ? 'bg-primary-800 text-primary-50' : 'bg-white' }} p-8 text-start shadow-soft sm:p-10" data-reveal="up" data-reveal-delay="{{ $i * 120 }}">
                        <div class="absolute inset-0 pattern-star {{ $i === 0 ? 'opacity-25' : 'opacity-50' }}" aria-hidden="true"></div>
                        <div class="relative">
                            <h3 class="font-heading text-2xl {{ $i === 0 ? 'text-white' : 'text-primary-800' }}">{{ $g("use_{$use}_title") }}</h3>
                            <ul class="mt-6 space-y-4">
                                @foreach (range(1, 3) as $tip)
                                    <li class="flex items-start gap-3">
                                        <svg class="mt-1 h-4 w-4 flex-shrink-0 {{ $i === 0 ? 'text-oud-300' : 'text-accent-400' }}" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="{{ $star }}"/></svg>
                                        <span class="leading-relaxed {{ $i === 0 ? 'text-primary-50/80' : 'text-primary-800/75' }}">{{ $g("use_{$use}_{$tip}") }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Safety and care --}}
    <section class="section-tight">
        <div class="container-x">
            <div class="relative overflow-hidden rounded-5xl border border-oud-300/40 bg-sand-100 p-8 sm:p-12" data-reveal="up">
                <div class="absolute inset-0 pattern-star opacity-40" aria-hidden="true"></div>
                <div class="relative grid gap-10 lg:grid-cols-3">
                    <div class="space-y-4 text-start">
                        <p class="eyebrow">{{ $g('safety_eyebrow') }}</p>
                        <h2 class="font-heading text-display-md text-primary-800">{{ $g('safety_title') }}</h2>
                        <p class="text-sm text-primary-800/65">{{ $g('safety_note') }}</p>
                    </div>
                    <ul class="grid gap-4 sm:grid-cols-2 lg:col-span-2">
                        @foreach ($safety as $n)
                            <li class="flex items-start gap-3 rounded-3xl bg-white/80 p-5 text-start shadow-sm">
                                <span class="inline-flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-full bg-accent-50 text-accent-500">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12l5 5L20 7"/></svg>
                                </span>
                                <span class="text-sm leading-relaxed text-primary-800/80">{{ $g("safety_$n") }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    </section>

    {{-- CTA --}}
    <section class="pb-20 pt-6 md:pb-28">
        <div class="container-x">
            <div class="relative overflow-hidden rounded-5xl bg-primary-800 px-6 py-14 text-center text-primary-50 shadow-lift sm:px-12 md:py-20" data-reveal="zoom">
                <div class="absolute inset-0 pattern-star opacity-25" aria-hidden="true"></div>
                <div class="absolute left-1/2 top-0 h-72 w-72 -translate-x-1/2 -translate-y-1/2 rounded-full bg-accent-400/30 blur-3xl" aria-hidden="true"></div>
                <div class="grain" aria-hidden="true"></div>
                <div class="relative mx-auto max-w-2xl space-y-5">
                    <h2 class="font-heading text-display-md text-white">{{ $g('cta_title') }}</h2>
                    <p class="text-primary-50/75">{{ $g('cta_text') }}</p>
                    <div class="flex flex-wrap justify-center gap-3 pt-2">
                        <a href="{{ r('products.index') }}" class="btn-accent btn-lg btn-shine" data-magnetic>{{ $g('cta_button') }}</a>
                        <a href="{{ r('faq') }}" class="btn-outline-light btn-lg">{{ __('footer.links.faq') }}</a>
                    </div>
                </div>
            </div>
        </div>
    </section>
</x-app-layout>
