@php
    $freeFrom = number_format((float) config('shop.shipping.free_threshold', 50), 0);
    $returnDays = (int) config('shop.returns.days', 14);

    // Category tiles link straight into the shop filter when the category
    // exists, otherwise to the collections overview.
    $homeCategories = \App\Models\Category::where('is_active', true)->get()->keyBy('slug');
    $categoryLink = fn (string $slug) => $homeCategories->has($slug)
        ? r('products.index', ['category' => $slug])
        : r('collections');

    // One real product photo for the mabkhara tile (falls back to SVG art).
    $mabkharaProduct = $homeCategories->has('mabkharas')
        ? \App\Models\Product::where('is_active', true)
            ->where('category_id', $homeCategories['mabkharas']->id)
            ->whereHas('images')
            ->with('images')
            ->latest()
            ->first()
        : null;

    $whatsappNumber = preg_replace('/\D+/', '', (string) config('services.whatsapp.number'));

    $marqueeItems = [
        __('home.marquee_abayas'),
        __('home.marquee_mabkharas'),
        __('home.marquee_bakhoor'),
        __('home.marquee_modest'),
        __('home.marquee_charcoal'),
        __('home.marquee_shipping', ['amount' => $freeFrom]),
    ];

    $trustBadges = [
        ['title' => __('ui.trust.shipping_title'), 'text' => __('ui.trust.shipping_text'), 'icon' => 'M3 7h11v9H3zM14 10h4l3 3v3h-7M7.5 19a1.5 1.5 0 100-3 1.5 1.5 0 000 3zM17.5 19a1.5 1.5 0 100-3 1.5 1.5 0 000 3z'],
        ['title' => __('ui.trust.returns_title'), 'text' => __('ui.trust.returns_text', ['days' => $returnDays]), 'icon' => 'M9 14L4 9l5-5M4 9h10.5a5.5 5.5 0 010 11H11'],
        ['title' => __('ui.trust.secure_title'), 'text' => \App\Support\Payments::onlineEnabled() ? __('ui.trust.secure_text') : __('ui.announcement.secure_cod'), 'icon' => 'M12 3l7 3v5c0 4.5-3 8.3-7 10-4-1.7-7-5.5-7-10V6l7-3zM9 12l2 2 4-4'],
        ['title' => __('ui.trust.support_title'), 'text' => __('ui.trust.support_text'), 'icon' => 'M21 12c0 4.4-4 8-9 8-1.5 0-3-.3-4.3-.9L3 20l1.4-3.7C3.5 15 3 13.6 3 12c0-4.4 4-8 9-8s9 3.6 9 8z'],
    ];

    $features = [
        ['title' => __('home.feature_modest_title'), 'desc' => __('home.feature_modest_desc'), 'icon' => 'M12 3c-1.7 0-3 1.3-3 3 0 .9.4 1.7 1 2.2L6 21h12L14 8.2c.6-.5 1-1.3 1-2.2 0-1.7-1.3-3-3-3z'],
        ['title' => __('home.feature_bakhoor_title'), 'desc' => __('home.feature_bakhoor_desc'), 'icon' => 'M12 3c1.5 2 1.5 3.5 0 5.5S10.5 12 12 14M8 21h8M9 21l-1-5h8l-1 5M7 16h10'],
        ['title' => __('home.feature_order_title'), 'desc' => __('home.feature_order_desc'), 'icon' => 'M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.4-4 8-9 8-1.5 0-3-.3-4.3-.9L3 20l1.4-3.7C3.5 15 3 13.6 3 12c0-4.4 4-8 9-8s9 3.6 9 8z'],
    ];

    $ritualSteps = [
        ['title' => __('home.ritual_step1_title'), 'text' => __('home.ritual_step1_text')],
        ['title' => __('home.ritual_step2_title'), 'text' => __('home.ritual_step2_text')],
        ['title' => __('home.ritual_step3_title'), 'text' => __('home.ritual_step3_text')],
    ];

    $arrow = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M13 6l6 6-6 6"/></svg>';
@endphp

<x-app-layout>
    {{-- 1. HERO --}}
    <section class="relative isolate overflow-hidden bg-sand-50">
        <div class="pattern-star absolute inset-0 -z-10 opacity-60 [mask-image:radial-gradient(ellipse_at_top_right,#000_20%,transparent_70%)] rtl:[mask-image:radial-gradient(ellipse_at_top_left,#000_20%,transparent_70%)]" aria-hidden="true"></div>
        <div class="absolute -top-32 end-[-10%] -z-10 h-[28rem] w-[28rem] rounded-full bg-accent-400/20 blur-3xl" aria-hidden="true"></div>
        <div class="absolute bottom-[-8rem] start-[-6rem] -z-10 h-[24rem] w-[24rem] rounded-full bg-oud-300/25 blur-3xl" aria-hidden="true"></div>
        <div class="grain" aria-hidden="true"></div>

        <div class="container-x relative grid items-center gap-12 pb-16 pt-10 md:pb-24 md:pt-16 lg:grid-cols-12 lg:gap-8 lg:pb-28">
            {{-- Copy --}}
            <div class="text-start lg:col-span-6 xl:col-span-6">
                <p class="eyebrow" data-reveal="up">{{ __('home.hero_tagline') }}</p>
                <h1 class="display-xl mt-6 text-balance" data-split>{{ __('home.hero_title') }}</h1>
                <p class="lead mt-6 max-w-xl" data-reveal="up" data-reveal-delay="200">{{ __('home.hero_subtitle') }}</p>

                <div class="mt-9 flex flex-col gap-3 sm:flex-row sm:items-center" data-reveal="up" data-reveal-delay="300">
                    <a href="{{ r('products.index') }}" class="btn-accent btn-lg btn-shine" data-magnetic>
                        {{ __('home.shop_now') }}
                        <span class="h-4 w-4 rtl:rotate-180">{!! $arrow !!}</span>
                    </a>
                    <a href="{{ r('collections') }}" class="btn-secondary btn-lg">{{ __('home.hero_cta_collections') }}</a>
                </div>

                <ul class="mt-9 flex flex-wrap gap-2" data-reveal="up" data-reveal-delay="400">
                    @foreach ([__('home.hero_chip_charcoal'), __('home.hero_chip_returns', ['days' => $returnDays]), __('home.hero_chip_languages')] as $chip)
                        <li class="chip">
                            <svg class="h-3.5 w-3.5 text-oud-500" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 0l3 9 9 3-9 3-3 9-3-9-9-3 9-3z"/></svg>
                            {{ $chip }}
                        </li>
                    @endforeach
                </ul>
            </div>

            {{-- Visual: arched photo + 3D mabkhara --}}
            <div class="relative lg:col-span-6 xl:col-span-6" data-reveal="zoom" data-reveal-delay="150">
                <div class="relative mx-auto w-full max-w-md lg:me-0 lg:ms-auto">
                    {{-- Gold arch outline behind the photo --}}
                    <div class="arch-mask absolute -inset-3 border border-oud-400/40 sm:-inset-4" aria-hidden="true"></div>

                    <div class="arch-mask relative aspect-[4/5] overflow-hidden bg-sand-200 shadow-lift">
                        <img src="{{ asset('images/banner.jpg') }}"
                             alt="{{ __('home.collection_hero_alt') }}"
                             class="h-full w-full scale-105 object-cover"
                             data-parallax="0.06"
                             fetchpriority="high">
                        <div class="absolute inset-0 bg-gradient-to-t from-primary-900/30 via-transparent to-transparent" aria-hidden="true"></div>
                    </div>

                    {{-- Floating glass card --}}
                    <div class="glass absolute -bottom-6 start-4 z-20 max-w-[15rem] rounded-3xl p-4 shadow-lift animate-float sm:-start-8 sm:p-5">
                        <div class="flex items-center gap-3">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-accent-400 text-white">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 7h11v9H3zM14 10h4l3 3v3h-7"/><circle cx="7.5" cy="17.5" r="1.5"/><circle cx="17.5" cy="17.5" r="1.5"/></svg>
                            </span>
                            <div class="text-start">
                                <p class="text-sm font-semibold text-primary-800">{{ __('home.hero_card_label') }}</p>
                                <p class="text-xs leading-snug text-primary-800/70">{{ __('home.hero_card_text', ['amount' => $freeFrom]) }}</p>
                            </div>
                        </div>
                    </div>

                    {{-- 3D mabkhara, overlapping the arch --}}
                    <div class="absolute -end-4 -top-6 z-10 h-44 w-44 sm:-end-10 sm:h-56 sm:w-56 lg:-end-12 lg:h-64 lg:w-64">
                        <div class="absolute inset-2 rounded-full bg-gradient-to-br from-oud-300/60 via-accent-300/30 to-transparent blur-xl" aria-hidden="true"></div>
                        <div class="glass absolute inset-4 rounded-full shadow-soft" aria-hidden="true"></div>
                        <div data-3d-scene="mabkhara" class="relative h-full w-full" role="img" aria-label="{{ __('home.hero_scene_label') }}"></div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- 2. MARQUEE --}}
    <section class="relative overflow-hidden border-y border-primary-800/10 bg-primary-800 py-5 text-sand-50" aria-label="{{ __('home.hero_tagline') }}">
        <div class="marquee">
            @for ($copy = 0; $copy < 2; $copy++)
                <div class="marquee-track" @if($copy) aria-hidden="true" @endif>
                    @foreach ([...$marqueeItems, ...$marqueeItems] as $item)
                        <span class="flex items-center gap-12 whitespace-nowrap font-heading text-xl md:text-2xl">
                            <span>{{ $item }}</span>
                            <svg class="h-4 w-4 text-oud-400" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 0l3 9 9 3-9 3-3 9-3-9-9-3 9-3z"/></svg>
                        </span>
                    @endforeach
                </div>
            @endfor
        </div>
    </section>

    {{-- 3. CATEGORY TILES --}}
    <section class="section overflow-hidden bg-sand-50">
        <div class="container-x">
            <div class="max-w-2xl text-start">
                <p class="eyebrow" data-reveal="up">{{ __('home.categories_eyebrow') }}</p>
                <h2 class="display-lg mt-4" data-split>{{ __('home.categories_title') }}</h2>
            </div>

            <div class="mt-12 grid gap-6 md:grid-cols-2 lg:gap-8" data-reveal-stagger="120">
                {{-- Abayas --}}
                <a href="{{ $categoryLink('abayas') }}"
                   class="group relative block aspect-[4/5] overflow-hidden rounded-5xl bg-sand-200 shadow-soft focus:outline-none focus-visible:ring-4 focus-visible:ring-accent-400/50 sm:aspect-[5/6] lg:aspect-[4/5]"
                   data-reveal="up" data-tilt data-tilt-max="6">
                    <img src="{{ asset('images/banner.jpg') }}" alt="" loading="lazy"
                         class="absolute inset-0 h-full w-full object-cover transition duration-1000 ease-out-expo group-hover:scale-105">
                    <div class="absolute inset-0 bg-gradient-to-t from-primary-900/80 via-primary-900/10 to-transparent" aria-hidden="true"></div>
                    <span class="tilt-glare"></span>
                    <div class="absolute inset-x-0 bottom-0 p-6 text-start sm:p-10" data-tilt-depth="30">
                        <h3 class="font-heading text-display-md text-white">{{ __('home.tile_abayas_title') }}</h3>
                        <p class="mt-3 max-w-sm text-base text-white/80">{{ __('home.tile_abayas_text') }}</p>
                        <span class="btn-light btn-sm mt-6">
                            {{ __('home.tile_cta') }}
                            <span class="h-4 w-4 transition-transform group-hover:translate-x-1 rtl:rotate-180 rtl:group-hover:-translate-x-1">{!! $arrow !!}</span>
                        </span>
                    </div>
                </a>

                {{-- Mabkharas --}}
                <a href="{{ $categoryLink('mabkharas') }}"
                   class="group relative block aspect-[4/5] overflow-hidden rounded-5xl bg-primary-800 shadow-soft focus:outline-none focus-visible:ring-4 focus-visible:ring-accent-400/50 sm:aspect-[5/6] lg:aspect-[4/5] md:mt-16"
                   data-reveal="up" data-tilt data-tilt-max="6">
                    <div class="pattern-star absolute inset-0 opacity-70" aria-hidden="true"></div>
                    <div class="absolute -top-24 end-[-4rem] h-80 w-80 rounded-full bg-accent-400/30 blur-3xl" aria-hidden="true"></div>
                    <div class="absolute bottom-24 start-[-4rem] h-64 w-64 rounded-full bg-oud-400/20 blur-3xl" aria-hidden="true"></div>

                    @if ($mabkharaProduct && $mabkharaProduct->images->isNotEmpty())
                        <div class="arch-mask absolute inset-x-10 top-10 bottom-44 overflow-hidden bg-sand-100 sm:inset-x-16">
                            <img src="{{ $mabkharaProduct->primaryImageUrl() }}" alt="{{ __('home.tile_mabkharas_alt') }}" loading="lazy"
                                 class="h-full w-full object-cover transition duration-1000 ease-out-expo group-hover:scale-105">
                        </div>
                    @else
                        {{-- Line-art mabkhara --}}
                        <svg class="absolute inset-x-0 top-10 mx-auto h-[55%] text-oud-300" viewBox="0 0 120 160" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                            <path d="M60 8c6 8 6 14 0 22s-6 14 0 22" opacity=".6"/>
                            <path d="M48 20c4 6 4 10 0 16s-4 10 0 16" opacity=".35"/>
                            <path d="M72 18c4 6 4 10 0 16s-4 10 0 16" opacity=".35"/>
                            <path d="M30 70h60l-8 22H38z"/>
                            <path d="M38 92h44v8H38z"/>
                            <path d="M50 100l-6 30h32l-6-30"/>
                            <path d="M36 130h48l6 12H30z"/>
                            <path d="M60 58l3 6 6 3-6 3-3 6-3-6-6-3 6-3z" fill="currentColor"/>
                        </svg>
                    @endif

                    <span class="tilt-glare"></span>
                    <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-primary-900 via-primary-900/80 to-transparent p-6 pt-16 text-start sm:p-10 sm:pt-20" data-tilt-depth="30">
                        <h3 class="font-heading text-display-md text-white">{{ __('home.tile_mabkharas_title') }}</h3>
                        <p class="mt-3 max-w-sm text-base text-white/75">{{ __('home.tile_mabkharas_text') }}</p>
                        <span class="btn-accent btn-sm mt-6">
                            {{ __('home.tile_cta') }}
                            <span class="h-4 w-4 transition-transform group-hover:translate-x-1 rtl:rotate-180 rtl:group-hover:-translate-x-1">{!! $arrow !!}</span>
                        </span>
                    </div>
                </a>
            </div>
        </div>
    </section>

    {{-- 4. NEW ARRIVALS --}}
    <section class="section relative overflow-hidden bg-white">
        <div class="container-x">
            <div class="flex flex-col gap-6 sm:flex-row sm:items-end sm:justify-between">
                <div class="max-w-2xl text-start">
                    <p class="eyebrow" data-reveal="up">{{ __('home.section_collection') }}</p>
                    <h2 class="display-lg mt-4" data-split>{{ __('home.new_arrivals_title') }}</h2>
                    <p class="lead mt-4" data-reveal="up" data-reveal-delay="150">{{ __('home.new_arrivals_subtitle') }}</p>
                </div>
                <a href="{{ r('products.index') }}" class="link-arrow shrink-0" data-reveal="up">
                    {{ __('home.view_all') }} {!! $arrow !!}
                </a>
            </div>

            @if ($newArrivals->isNotEmpty())
                <div class="mt-12 grid grid-cols-2 gap-x-4 gap-y-10 lg:grid-cols-4 lg:gap-x-6" data-reveal-stagger="90">
                    @foreach ($newArrivals as $product)
                        <div data-reveal="up">
                            <x-product-card :product="$product" />
                        </div>
                    @endforeach
                </div>
            @else
                <div class="card mt-12 px-6 py-16 text-center">
                    <p class="lead">{{ __('home.featured_coming_soon') }}</p>
                </div>
            @endif
        </div>
    </section>

    {{-- 5. BAKHOOR RITUAL (dark) --}}
    <section class="relative isolate overflow-hidden bg-primary-800 text-sand-50">
        <div class="pattern-star absolute inset-0 -z-10 opacity-40" aria-hidden="true"></div>
        <div class="absolute start-1/2 top-1/3 -z-10 h-[32rem] w-[32rem] -translate-x-1/2 rounded-full bg-accent-400/20 blur-3xl rtl:translate-x-1/2" aria-hidden="true"></div>

        <div class="container-x section grid items-center gap-12 lg:grid-cols-2 lg:gap-16">
            <div class="relative order-last h-[360px] sm:h-[460px] lg:order-first lg:h-[560px]" data-reveal="zoom">
                {{-- Static fallback behind the canvas --}}
                <div class="arch-mask absolute inset-x-6 inset-y-0 bg-gradient-to-b from-primary-700 via-primary-800 to-primary-900 ring-1 ring-oud-400/20 sm:inset-x-16" aria-hidden="true">
                    <div class="absolute inset-x-0 bottom-10 mx-auto h-40 w-40 rounded-full bg-oud-400/25 blur-3xl"></div>
                </div>
                <div data-3d-scene="mabkhara" data-3d-theme="dark" class="relative h-full w-full" role="img" aria-label="{{ __('home.hero_scene_label') }}"></div>
            </div>

            <div class="text-start">
                <p class="eyebrow text-oud-300" data-reveal="up">{{ __('home.ritual_eyebrow') }}</p>
                <h2 class="mt-4 font-heading text-display-lg text-white" data-split>{{ __('home.ritual_title') }}</h2>
                <p class="mt-6 max-w-xl text-lg leading-relaxed text-sand-50/70" data-reveal="up" data-reveal-delay="150">{{ __('home.ritual_text') }}</p>

                <ol class="mt-10 space-y-4" data-reveal-stagger="120">
                    @foreach ($ritualSteps as $i => $step)
                        <li class="glass-dark flex gap-5 rounded-3xl p-5 sm:p-6" data-reveal="start">
                            <span class="font-heading text-3xl leading-none text-oud-300" aria-hidden="true">{{ sprintf('%02d', $i + 1) }}</span>
                            <div>
                                <h3 class="text-lg font-semibold text-white">{{ $step['title'] }}</h3>
                                <p class="mt-1 text-sand-50/70">{{ $step['text'] }}</p>
                            </div>
                        </li>
                    @endforeach
                </ol>

                <div class="mt-10 flex flex-col gap-3 sm:flex-row" data-reveal="up">
                    <a href="{{ r('bakhoor-guide') }}" class="btn-accent btn-shine">{{ __('home.ritual_cta') }}</a>
                    <a href="{{ $categoryLink('mabkharas') }}" class="btn-outline-light">{{ __('home.ritual_shop') }}</a>
                </div>
            </div>
        </div>
    </section>

    {{-- 6. BESTSELLERS --}}
    @if ($bestsellers->count() >= 4)
        <section class="section overflow-hidden bg-sand-100">
            <div class="container-x">
                <div class="flex flex-col gap-6 sm:flex-row sm:items-end sm:justify-between">
                    <div class="max-w-2xl text-start">
                        <p class="eyebrow" data-reveal="up">{{ __('home.section_most_loved') }}</p>
                        <h2 class="display-lg mt-4" data-split>{{ __('home.bestsellers_title') }}</h2>
                        <p class="lead mt-4" data-reveal="up" data-reveal-delay="150">{{ __('home.bestsellers_subtitle') }}</p>
                    </div>
                    <a href="{{ r('products.index') }}" class="link-arrow shrink-0" data-reveal="up">
                        {{ __('home.view_all') }} {!! $arrow !!}
                    </a>
                </div>

                <div class="mt-12 grid grid-cols-2 gap-x-4 gap-y-10 lg:grid-cols-4 lg:gap-x-6" data-reveal-stagger="90">
                    @foreach ($bestsellers as $product)
                        <div data-reveal="up">
                            <x-product-card :product="$product" />
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- 7. VALUES + TRUST --}}
    <section class="section relative overflow-hidden bg-sand-50">
        <div class="absolute -end-32 top-0 h-96 w-96 rounded-full bg-oud-300/20 blur-3xl" aria-hidden="true"></div>
        <div class="container-x relative">
            <div class="mx-auto max-w-3xl text-center">
                <p class="eyebrow justify-center" data-reveal="up">{{ __('home.values_eyebrow') }}</p>
                <h2 class="display-lg mt-4 text-balance" data-split>{{ __('home.features_title') }}</h2>
                <p class="lead mt-5" data-reveal="up" data-reveal-delay="150">{{ __('home.features_subtitle') }}</p>
            </div>

            <div class="mt-14 grid gap-6 md:grid-cols-3" data-reveal-stagger="120">
                @foreach ($features as $feature)
                    <article class="card card-hover relative overflow-hidden p-8 text-start" data-reveal="up">
                        <div class="pattern-star absolute -end-10 -top-10 h-40 w-40 rounded-full opacity-70" aria-hidden="true"></div>
                        <span class="relative flex h-14 w-14 items-center justify-center rounded-2xl bg-accent-400/10 text-accent-500">
                            <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $feature['icon'] }}"/></svg>
                        </span>
                        <h3 class="relative mt-6 font-heading text-2xl text-primary-800">{{ $feature['title'] }}</h3>
                        <p class="relative mt-3 leading-relaxed text-primary-800/70">{{ $feature['desc'] }}</p>
                    </article>
                @endforeach
            </div>

            <ul class="mt-12 grid grid-cols-1 gap-px overflow-hidden rounded-4xl border border-primary-800/10 bg-primary-800/10 sm:grid-cols-2 lg:grid-cols-4" data-reveal="up">
                @foreach ($trustBadges as $badge)
                    <li class="flex items-start gap-4 bg-white/80 p-6 text-start backdrop-blur">
                        <svg class="mt-0.5 h-6 w-6 shrink-0 text-oud-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $badge['icon'] }}"/></svg>
                        <div>
                            <p class="font-semibold text-primary-800">{{ $badge['title'] }}</p>
                            <p class="mt-1 text-sm text-primary-800/65">{{ $badge['text'] }}</p>
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    {{-- 8. BRAND STORY --}}
    <section class="section relative overflow-hidden bg-white">
        <div class="container-x grid items-center gap-14 lg:grid-cols-2 lg:gap-20">
            <div class="relative" data-reveal="clip">
                <div class="relative mx-auto aspect-[4/5] max-w-md overflow-hidden rounded-5xl bg-sand-200 shadow-lift lg:mx-0">
                    <img src="{{ asset('images/banner.jpg') }}" alt="{{ __('home.story_image_alt') }}" loading="lazy"
                         class="absolute inset-x-0 -top-[10%] h-[120%] w-full object-cover" data-parallax="0.12">
                </div>
                <div class="glass absolute -bottom-6 end-2 rounded-3xl px-6 py-5 text-start shadow-lift sm:end-8 lg:end-0" data-reveal="up" data-reveal-delay="250">
                    <p class="font-heading text-3xl text-primary-800">{{ __('home.story_since') }}</p>
                    <p class="mt-1 text-sm text-primary-800/70">{{ __('home.story_since_text') }}</p>
                </div>
                <svg class="absolute -start-6 -top-6 h-20 w-20 text-oud-400/60 animate-spin-slow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width=".6" aria-hidden="true"><path d="M12 1l3 8 8 3-8 3-3 8-3-8-8-3 8-3z"/><rect x="6.5" y="6.5" width="11" height="11" transform="rotate(45 12 12)"/></svg>
            </div>

            <div class="text-start">
                <p class="eyebrow" data-reveal="up">{{ __('home.section_our_story') }}</p>
                <h2 class="display-lg mt-4" data-split>{{ __('home.story_title') }}</h2>
                <p class="lead mt-6" data-reveal="up" data-reveal-delay="100">{{ __('home.story_paragraph_1') }}</p>
                <p class="mt-5 text-lg leading-relaxed text-primary-800/70" data-reveal="up" data-reveal-delay="200">{{ __('home.story_paragraph_2') }}</p>
                <a href="{{ r('about') }}" class="link-arrow mt-8" data-reveal="up" data-reveal-delay="300">
                    {{ __('home.learn_more') }} {!! $arrow !!}
                </a>
            </div>
        </div>
    </section>

    {{-- 9. HELP CTA --}}
    <section class="relative overflow-hidden bg-sand-50 pb-20 md:pb-28">
        <div class="container-x">
            <div class="relative isolate overflow-hidden rounded-5xl bg-gradient-to-br from-accent-500 via-accent-600 to-accent-700 px-6 py-14 text-white shadow-glow sm:px-12 md:py-20" data-reveal="zoom">
                <div class="pattern-star absolute inset-0 -z-10 opacity-40 mix-blend-soft-light" aria-hidden="true"></div>
                <div class="grain" aria-hidden="true"></div>
                <div class="absolute -end-20 -top-20 -z-10 h-72 w-72 rounded-full bg-white/15 blur-3xl" aria-hidden="true"></div>

                <div class="grid items-center gap-10 lg:grid-cols-5">
                    <div class="text-start lg:col-span-3">
                        <p class="eyebrow text-white/90">{{ __('home.cta_eyebrow') }}</p>
                        <h2 class="mt-4 font-heading text-display-md text-white">{{ __('home.cta_title') }}</h2>
                        <p class="mt-4 max-w-xl text-lg leading-relaxed text-white/85">{{ __('home.cta_text') }}</p>
                    </div>
                    <div class="flex flex-col gap-3 sm:flex-row lg:col-span-2 lg:flex-col lg:items-stretch">
                        <a href="{{ r('size-guide') }}" class="btn-light btn-lg" data-magnetic>{{ __('home.cta_size_guide') }}</a>
                        @if ($whatsappNumber !== '')
                            <a href="https://wa.me/{{ $whatsappNumber }}" target="_blank" rel="noopener noreferrer" class="btn-outline-light btn-lg">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M17.5 14.4c-.3-.1-1.8-.9-2-1-.3-.1-.5-.1-.7.1-.2.3-.8 1-.9 1.2-.2.2-.3.2-.6.1-.3-.1-1.3-.5-2.4-1.5-.9-.8-1.5-1.8-1.7-2.1-.2-.3 0-.5.1-.6l.4-.5c.1-.2.2-.3.3-.5.1-.2 0-.4 0-.5l-.9-2.2c-.2-.6-.5-.5-.7-.5h-.6c-.2 0-.5.1-.8.4-.3.3-1 1-1 2.5s1.1 2.9 1.2 3.1c.1.2 2.1 3.2 5.1 4.5.7.3 1.3.5 1.7.6.7.2 1.4.2 1.9.1.6-.1 1.8-.7 2-1.4.2-.7.2-1.3.2-1.4-.1-.2-.3-.2-.6-.4zM12 21.8c-1.8 0-3.5-.5-5-1.4l-.4-.2-3.7 1 1-3.6-.2-.4A9.8 9.8 0 1112 21.8z"/></svg>
                                {{ __('home.cta_whatsapp') }}
                            </a>
                        @else
                            <a href="{{ r('contact') }}" class="btn-outline-light btn-lg">{{ __('home.cta_contact') }}</a>
                        @endif
                        <a href="{{ r('shipping-returns') }}" class="inline-flex items-center justify-center gap-2 py-2 text-sm font-semibold text-white/90 underline-offset-4 hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-white/70 rounded-full">
                            {{ __('home.cta_shipping') }}
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>
</x-app-layout>
