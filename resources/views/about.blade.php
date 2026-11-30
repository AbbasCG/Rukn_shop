<x-app-layout :title="__('seo.about_title')" :description="__('seo.about_description')">
    {{-- 1) Cinematic hero: flowing silk on charcoal --}}
    <section class="relative isolate overflow-hidden bg-primary-800 text-primary-50">
        {{-- Static fallback (no WebGL / before the scene loads) --}}
        <div class="absolute inset-0 -z-10 bg-gradient-to-br from-primary-900 via-primary-800 to-accent-900/60" aria-hidden="true"></div>
        <div class="absolute inset-0 -z-10 pattern-star opacity-40" aria-hidden="true"></div>
        <div class="absolute inset-0 -z-10" aria-hidden="true">
            <div data-3d-scene="silk" data-3d-theme="dark" class="h-full w-full"></div>
        </div>
        {{-- Keeps the text readable over the bright folds of the fabric --}}
        <div class="absolute inset-0 -z-10 bg-gradient-to-r from-primary-900/85 via-primary-900/45 to-transparent rtl:bg-gradient-to-l" aria-hidden="true"></div>
        <div class="absolute inset-x-0 bottom-0 -z-10 h-40 bg-gradient-to-t from-primary-900/80 to-transparent" aria-hidden="true"></div>
        <div class="grain" aria-hidden="true"></div>

        <div class="container-x flex min-h-[72vh] flex-col justify-end py-20 md:py-28">
            <div class="max-w-3xl space-y-6 text-start">
                <p class="eyebrow text-oud-300" data-reveal="up">{{ __('about.since') }}</p>
                <h1 class="font-heading text-display-lg text-white md:text-display-xl" data-split>{{ __('about.title') }}</h1>
                <p class="text-lg leading-relaxed text-primary-50/80 md:text-xl" data-reveal="up" data-reveal-delay="200">{{ __('about.subtitle') }}</p>
                <div class="flex flex-wrap gap-3 pt-2" data-reveal="up" data-reveal-delay="320">
                    <a href="{{ r('products.index') }}" class="btn-accent btn-shine" data-magnetic>{{ __('about.cta_shop_now') }}</a>
                    <a href="#about-story" class="btn-outline-light">{{ __('about.hero_read_story') }}</a>
                </div>
            </div>
        </div>
    </section>

    {{-- 2) Story in alternating image / text blocks --}}
    <section id="about-story" class="section overflow-hidden scroll-mt-24">
        <div class="container-x space-y-24 md:space-y-32">
            {{-- Block A: image start, text end --}}
            <div class="grid items-center gap-12 md:grid-cols-2 lg:gap-20">
                <div class="relative" data-reveal="start">
                    <div class="absolute -inset-4 -z-10 rounded-5xl pattern-star opacity-70" aria-hidden="true"></div>
                    <div class="arch-mask relative aspect-[4/5] overflow-hidden bg-sand-200 shadow-lift">
                        <img src="{{ asset('images/banner.jpg') }}" alt="{{ __('about.story_image_alt') }}"
                             class="absolute inset-0 h-[115%] w-full object-cover" data-parallax="0.12" loading="lazy" decoding="async">
                    </div>
                </div>
                <div class="space-y-5 text-start" data-reveal="end">
                    <p class="eyebrow">{{ __('about.story_eyebrow') }}</p>
                    <h2 class="display-md">{{ __('about.story_title') }}</h2>
                    <p class="lead">{{ __('about.description') }}</p>
                    <p class="leading-relaxed text-primary-800/75">{{ __('about.story_paragraph_1') }}</p>
                </div>
            </div>

            {{-- Block B: text start, art end --}}
            <div class="grid items-center gap-12 md:grid-cols-2 lg:gap-20">
                <div class="order-2 space-y-5 text-start md:order-1" data-reveal="start">
                    <p class="eyebrow">{{ __('about.name_eyebrow') }}</p>
                    <h2 class="display-md">{{ __('about.name_title') }}</h2>
                    <p class="leading-relaxed text-primary-800/75">{{ __('about.name_text') }}</p>
                    <p class="leading-relaxed text-primary-800/75">{{ __('about.story_paragraph_2') }}</p>
                    <ul class="space-y-3 pt-2">
                        @foreach (['bullet_1', 'bullet_2', 'bullet_3'] as $bullet)
                            <li class="flex items-start gap-3">
                                <svg class="mt-1 h-4 w-4 flex-shrink-0 text-oud-500" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2l2.6 6.4L21 11l-6.4 2.6L12 20l-2.6-6.4L3 11l6.4-2.6z"/></svg>
                                <span class="text-primary-800/85">{{ __("about.$bullet") }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
                <div class="order-1 md:order-2" data-reveal="end">
                    <div class="relative aspect-square overflow-hidden rounded-5xl bg-gradient-to-br from-sand-100 via-sand-200 to-oud-300/40 shadow-soft">
                        <div class="absolute inset-0 pattern-star" aria-hidden="true"></div>
                        <svg class="absolute inset-0 m-auto h-3/4 w-3/4 text-oud-500/70" viewBox="0 0 200 200" fill="none" stroke="currentColor" stroke-width="1" aria-hidden="true" data-parallax="0.08">
                            <path d="M100 10l22 53 53 22-53 22-22 53-22-53-53-22 53-22z"/>
                            <rect x="45" y="45" width="110" height="110" transform="rotate(45 100 100)"/>
                            <rect x="45" y="45" width="110" height="110"/>
                            <circle cx="100" cy="100" r="34"/>
                            <circle cx="100" cy="100" r="88" stroke-dasharray="2 6"/>
                        </svg>
                        <div class="absolute inset-0 flex items-center justify-center">
                            <img src="{{ asset('images/dark-logo.svg') }}" alt="" class="h-16 w-auto opacity-80 md:h-20" aria-hidden="true">
                        </div>
                        <div class="grain" aria-hidden="true"></div>
                    </div>
                    <p class="mt-4 text-sm text-primary-800/60 text-start">{{ __('about.experience_description') }}</p>
                </div>
            </div>
        </div>
    </section>

    {{-- 3) Values --}}
    <section class="section-tight relative overflow-hidden bg-sand-100">
        <div class="absolute inset-0 pattern-star opacity-50" aria-hidden="true"></div>
        <div class="container-x relative">
            <div class="mx-auto max-w-2xl space-y-4 text-center" data-reveal="up">
                <p class="eyebrow justify-center">{{ __('about.values_eyebrow') }}</p>
                <h2 class="display-md">{{ __('about.values_title') }}</h2>
            </div>

            @php
                $values = [
                    ['title' => __('about.value_fast_shipping_title'), 'text' => policy_text('about.value_fast_shipping_desc'),
                     'icon' => 'M3 7h11v8H3zM14 10h4l3 3v2h-7zM7 18.5a1.5 1.5 0 100-3 1.5 1.5 0 000 3zM17 18.5a1.5 1.5 0 100-3 1.5 1.5 0 000 3z'],
                    ['title' => __('about.value_quality_title'), 'text' => __('about.value_quality_desc'),
                     'icon' => 'M12 3l2.4 5.6L20 9.5l-4.3 3.9 1.2 5.9L12 16.4l-4.9 2.9 1.2-5.9L4 9.5l5.6-.9z'],
                    ['title' => __(\App\Support\Payments::textKey('about.value_secure_title')), 'text' => __(\App\Support\Payments::textKey('about.value_secure_desc')),
                     'icon' => 'M12 3l7 3v5c0 4.5-3 8.3-7 10-4-1.7-7-5.5-7-10V6zM9 12l2 2 4-4'],
                    ['title' => __('about.value_support_title'), 'text' => __('about.value_support_desc'),
                     'icon' => 'M4 5h16v11H8l-4 4zM8 9h8M8 12h5'],
                ];
            @endphp
            <div class="mt-14 grid gap-6 sm:grid-cols-2 lg:grid-cols-4" data-reveal-stagger="90">
                @foreach ($values as $value)
                    <article class="card relative h-full overflow-hidden p-7 text-start" data-tilt data-tilt-max="7" data-reveal="up">
                        <span class="tilt-glare" aria-hidden="true"></span>
                        <div class="mb-6 inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-primary-800 text-oud-300" data-tilt-depth style="--depth: 30px">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="{{ $value['icon'] }}"/></svg>
                        </div>
                        <h3 class="font-heading text-xl text-primary-800">{{ $value['title'] }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-primary-800/70">{{ $value['text'] }}</p>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 4) CTA --}}
    <section class="section-tight">
        <div class="container-x">
            <div class="relative overflow-hidden rounded-5xl bg-primary-800 px-6 py-14 text-primary-50 shadow-lift sm:px-12 md:py-20" data-reveal="zoom">
                <div class="absolute inset-0 pattern-star opacity-30" aria-hidden="true"></div>
                <div class="absolute -end-24 -top-24 h-72 w-72 rounded-full bg-accent-400/30 blur-3xl" aria-hidden="true"></div>
                <div class="grain" aria-hidden="true"></div>
                <div class="relative flex flex-col gap-8 md:flex-row md:items-center md:justify-between">
                    <div class="max-w-xl space-y-3 text-start">
                        <h2 class="font-heading text-display-md text-white">{{ __('about.cta_title') }}</h2>
                        <p class="text-primary-50/75">{{ __('about.cta_description') }}</p>
                    </div>
                    <div class="flex flex-wrap gap-3">
                        <a href="{{ r('products.index') }}" class="btn-accent btn-lg btn-shine" data-magnetic>{{ __('about.cta_shop_now') }}</a>
                        <a href="{{ r('contact') }}" class="btn-outline-light btn-lg">{{ __('about.cta_contact_us') }}</a>
                    </div>
                </div>
            </div>
        </div>
    </section>
</x-app-layout>
