@php
    // Sizes & colours: data for the productOptions picker (resources/js/app.js).
    $product->loadMissing('variants');
    $hasVariants = $product->hasVariants();
    // Abaya length guide (only for products sold in lengths).
    $sizeGuide = $product->size_system === 'lengths' ? \App\Models\SizeGuideRow::ordered() : collect();
    [$minPrice, $maxPrice] = $product->priceRange();
    $defaultPriceText = $minPrice < $maxPrice ? __('product.price_from', ['price' => money($minPrice)]) : money($minPrice);
    [$regularMin, $regularMax] = $product->regularPriceRange();
    // Crossed-out regular price while a reduction runs.
    $defaultWasText = $minPrice < $regularMin
        ? ($regularMin < $regularMax ? __('product.price_from', ['price' => money($regularMin)]) : money($regularMin))
        : null;
    $saleRunning = $product->saleIsRunning();
    $variantOptions = $hasVariants ? [
        'sizes' => array_values($product->sizes ?? []),
        'sizeSystem' => $product->size_system,
        'colors' => collect($product->colors ?? [])->map(fn ($c) => [
            'key' => $c['key'], 'hex' => $c['hex'] ?? '#ffffff', 'name' => $product->colorName($c['key']),
        ])->values()->all(),
        'variants' => $product->variants->map(fn ($v) => [
            'id' => $v->id, 'size' => $v->size, 'color' => $v->color_key, 'stock' => (int) $v->stock,
            'priceText' => money($v->setRelation('product', $product)->effectivePrice()),
            'wasText' => $v->isOnSale() ? money($v->regularPrice()) : null,
        ])->values()->all(),
        'defaultPriceText' => $defaultPriceText,
        'defaultWasText' => $defaultWasText,
        'texts' => [
            'choose' => __('product.choose_options'),
            'outOfStock' => __('product.out_of_stock'),
            'inStock' => __('product.in_stock_available', ['count' => ':count']),
            'add' => __('product.add_to_cart'),
        ],
    ] : null;

    // Published reviews (the controller passes approved ones only).
    $reviewCount = $reviews->count();
    $averageRating = $reviewCount ? round((float) $reviews->avg('rating'), 1) : 0.0;

    $seoImage = url($product->primaryImageUrl());
    // AI-written SEO texts when there are some, else the product texts.
    $seoDescription = $product->seoText('description') ?? ($product->short_description ?: $product->long_description);
    $seoTitle = $product->seoText('title') ?? $product->name;
    $productUrl = r('products.show', $product);

    // schema.org Product + BreadcrumbList, so search results can show price and availability.
    $structuredData = [
        [
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $product->name,
            'description' => \Illuminate\Support\Str::limit(strip_tags((string) $seoDescription), 5000, ''),
            'image' => [$seoImage],
            'url' => $productUrl,
            'brand' => ['@type' => 'Brand', 'name' => __('seo.site_name')],
            'category' => $product->category?->display_name,
            // One price, or a range when sizes/colours are priced differently.
            'offers' => array_merge(
                $minPrice < $maxPrice
                    ? ['@type' => 'AggregateOffer', 'lowPrice' => number_format($minPrice, 2, '.', ''),
                       'highPrice' => number_format($maxPrice, 2, '.', ''), 'offerCount' => $product->variants->count()]
                    : ['@type' => 'Offer', 'price' => number_format($minPrice, 2, '.', '')],
                [
                    'url' => $productUrl,
                    'priceCurrency' => 'EUR',
                    'availability' => $product->stock > 0 ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
                    'itemCondition' => 'https://schema.org/NewCondition',
                ],
                // A reduced price with an end date: tell search engines until when.
                $saleRunning && $product->sale_ends_at
                    ? ['priceValidUntil' => $product->saleLastDay()->toDateString()]
                    : [],
            ),
        ],
        [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => array_values(array_filter([
                ['@type' => 'ListItem', 'position' => 1, 'name' => __('home.nav_home'), 'item' => r('home')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => __('seo.shop_title'), 'item' => r('products.index')],
                $product->category ? ['@type' => 'ListItem', 'position' => 3, 'name' => $product->category->display_name,
                    'item' => r('products.index', ['category' => $product->category->slug])] : null,
                ['@type' => 'ListItem', 'position' => $product->category ? 4 : 3, 'name' => $product->name],
            ])),
        ],
    ];
    // Star ratings in search results, only with real published reviews.
    if ($reviewCount > 0) {
        $structuredData[0]['aggregateRating'] = [
            '@type' => 'AggregateRating',
            'ratingValue' => number_format($averageRating, 1, '.', ''),
            'reviewCount' => $reviewCount,
            'bestRating' => 5,
            'worstRating' => 1,
        ];
        $structuredData[0]['review'] = $reviews->take(5)->map(fn ($review) => array_filter([
            '@type' => 'Review',
            'author' => ['@type' => 'Person', 'name' => $review->author_name],
            'datePublished' => ($review->approved_at ?? $review->created_at)->toDateString(),
            'reviewRating' => ['@type' => 'Rating', 'ratingValue' => $review->rating, 'bestRating' => 5, 'worstRating' => 1],
            'reviewBody' => $review->comment,
        ]))->values()->all();
    }
@endphp
@push('structured-data')
    <meta property="product:price:amount" content="{{ number_format($minPrice, 2, '.', '') }}">
    <meta property="product:price:currency" content="EUR">
    <meta property="product:availability" content="{{ $product->stock > 0 ? 'in stock' : 'out of stock' }}">
    <script type="application/ld+json">{!! json_encode($structuredData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endpush
@php
    // Gallery: the product's own photos (primary first). A mabkhara without
    // photos gets the 3D mabkhara instead of the placeholder.
    $photos = $product->imageUrls();
    $useScene = empty($photos) && str_contains((string) $product->category?->slug, 'mabkhar');
    $galleryImages = $photos ?: [$product->primaryImageUrl()];
    // Photo descriptions (alt text) by URL, written by AI.
    $photoAlts = $product->images->mapWithKeys(fn ($image) => [$product->imageUrlFromPath($image->path) => $image->altText()])->filter()->all();
    $fallbackImage = asset(\App\Models\Product::FALLBACK_IMAGE);

    // Countdown only for a reduction that ends within two weeks.
    $saleEndsAt = $saleRunning && $product->sale_ends_at && $product->sale_ends_at->lte(now()->addDays(14))
        ? $product->sale_ends_at : null;

    $specifications = collect($product->specifications ?? [])
        ->filter(fn ($spec) => is_array($spec)
            && isset($spec['key'], $spec['value'])
            && trim((string) $spec['key']) !== ''
            && trim((string) $spec['value']) !== '')
        ->values();

    $trustBadges = [
        ['title' => __('ui.trust.shipping_title'), 'text' => policy_text('product.free_shipping_threshold'),
         'icon' => 'M8.25 18.75a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 0 1-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 0 0-3.213-9.193 2.056 2.056 0 0 0-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 0 0-10.026 0 1.106 1.106 0 0 0-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12'],
        ['title' => __('ui.trust.returns_title'), 'text' => __('ui.trust.returns_text', ['days' => config('shop.returns.days')]),
         'icon' => 'M9 15 3 9m0 0 6-6M3 9h12a6 6 0 0 1 0 12h-3'],
        ['title' => __('ui.trust.secure_title'), 'text' => policy_text(\App\Support\Payments::textKey('product.secure_payment')),
         'icon' => 'M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z'],
        ['title' => __('ui.trust.support_title'), 'text' => __('ui.trust.support_text'),
         'icon' => 'M8.625 12a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H8.25m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H12m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 0 1-2.555-.337A5.972 5.972 0 0 1 5.41 20.97a5.969 5.969 0 0 1-.474-.065 4.48 4.48 0 0 0 .978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25Z'],
    ];
    $pill = 'inline-flex h-11 min-w-12 items-center justify-center gap-2 rounded-full border px-4 text-sm font-medium transition duration-300';
@endphp
<x-app-layout :title="$seoTitle" :description="$seoDescription" :image="$seoImage" type="product" :noindex="! $product->is_active">
    @unless($product->is_active)
        {{-- Only admins reach this page for a hidden product. --}}
        <div class="bg-oud-300/60 px-4 py-3 text-center text-sm text-primary-800">{{ __('product.hidden_notice') }}</div>
    @endunless

    <div class="relative">
        {{-- Soft sand wash behind the gallery --}}
        <div class="pointer-events-none absolute inset-x-0 top-0 h-[28rem] bg-gradient-to-b from-sand-100 to-transparent" aria-hidden="true"></div>

        <div class="container-x relative pb-16 pt-6 md:pb-24 md:pt-8">
            <!-- Breadcrumbs -->
            <nav aria-label="Breadcrumb" class="mb-6 text-xs text-primary-800/60 md:mb-8">
                <ol class="flex flex-wrap items-center gap-2">
                    <li><a href="{{ r('home') }}" class="transition hover:text-accent-500">{{ __('product.breadcrumb_home') }}</a></li>
                    <li class="text-oud-500" aria-hidden="true">/</li>
                    <li><a href="{{ r('products.index') }}" class="transition hover:text-accent-500">{{ __('product.breadcrumb_products') }}</a></li>
                    @if($product->category)
                        <li class="text-oud-500" aria-hidden="true">/</li>
                        <li><a href="{{ r('categories.show', ['category' => $product->category]) }}" class="transition hover:text-accent-500">{{ $product->category->display_name }}</a></li>
                    @endif
                    <li class="text-oud-500" aria-hidden="true">/</li>
                    <li class="max-w-[16rem] truncate font-medium text-primary-800" aria-current="page"><bdi>{{ $product->name }}</bdi></li>
                </ol>
            </nav>

            <div class="grid grid-cols-1 gap-10 lg:grid-cols-12 lg:gap-x-12 xl:gap-x-16">
                {{-- ============ GALLERY ============ --}}
                <section class="lg:col-span-7 lg:row-start-1" aria-label="{{ __('product.page.gallery') }}" data-reveal="up">
                    @if($useScene)
                        <div class="group/scene relative aspect-[4/5] overflow-hidden rounded-4xl bg-gradient-to-b from-primary-800 via-primary-900 to-primary-900 shadow-lift">
                            {{-- Static fallback (no WebGL): warm glow + star pattern --}}
                            <div class="absolute inset-0 bg-[radial-gradient(circle_at_50%_70%,rgba(205,166,107,0.35),transparent_60%)]" aria-hidden="true"></div>
                            <div class="pattern-star absolute inset-0 opacity-40" aria-hidden="true"></div>
                            <svg class="absolute inset-x-0 bottom-[18%] mx-auto h-1/2 w-1/2 text-oud-400/40 transition-opacity duration-1000 group-has-[.is-ready]/scene:opacity-0" viewBox="0 0 120 160" fill="none" aria-hidden="true">
                                <path d="M30 150h60l-6-40H36z M40 110l4-30h32l4 30 M50 80c0-14 4-24 10-30 6 6 10 16 10 30" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/>
                                <path d="M60 40c-6-8 6-14 0-24 M70 44c-4-6 4-10 0-18" stroke="currentColor" stroke-width="1.2" stroke-linecap="round"/>
                            </svg>
                            <div data-3d-scene="mabkhara" data-3d-theme="dark" class="absolute inset-0" role="img" aria-label="{{ __('product.page.mabkhara_3d') }}"></div>
                            @if($saleRunning)
                                <x-sale.badge :product="$product" class="absolute start-5 top-5 text-xs" />
                            @endif
                        </div>
                    @else
                        <div
                            x-data="{
                                active: 0,
                                count: {{ count($galleryImages) }},
                                startX: null,
                                zoom: false, ox: 50, oy: 50,
                                rtl: document.documentElement.dir === 'rtl',
                                go(i) { this.active = (i + this.count) % this.count; this.zoom = false; },
                                swipe(dx) { if (Math.abs(dx) < 40) return; this.go(this.active + ((dx < 0) !== this.rtl ? 1 : -1)); },
                                move(e) {
                                    if (! window.matchMedia('(hover: hover) and (pointer: fine)').matches) return;
                                    const r = e.currentTarget.getBoundingClientRect();
                                    this.ox = ((e.clientX - r.left) / r.width) * 100;
                                    this.oy = ((e.clientY - r.top) / r.height) * 100;
                                    this.zoom = true;
                                },
                            }"
                            @keydown.arrow-right="go(active + (rtl ? -1 : 1))" @keydown.arrow-left="go(active + (rtl ? 1 : -1))"
                            class="flex flex-col gap-4 lg:flex-row-reverse"
                        >
                            <!-- Main stage -->
                            <div class="group/stage relative aspect-[4/5] flex-1 overflow-hidden rounded-4xl bg-sand-100 shadow-soft ring-1 ring-primary-800/5"
                                 @touchstart.passive="startX = $event.touches[0].clientX"
                                 @touchend="startX !== null && swipe($event.changedTouches[0].clientX - startX); startX = null"
                                 @mousemove="move($event)" @mouseleave="zoom = false"
                                 :class="zoom ? 'cursor-zoom-out' : 'lg:cursor-zoom-in'">
                                @foreach($galleryImages as $i => $src)
                                    <img
                                        @if($i === 0) id="mainProductImage" @endif
                                        src="{{ $src }}"
                                        alt="{{ $photoAlts[$src] ?? ($i === 0 ? $product->name : __('product.page.image_alt', ['name' => $product->name, 'number' => $i + 1])) }}"
                                        @if($i > 0) loading="lazy" @else fetchpriority="high" @endif
                                        decoding="async"
                                        class="absolute inset-0 h-full w-full object-cover transition-[opacity,transform] duration-700 ease-out-expo {{ $i === 0 ? 'opacity-100' : 'pointer-events-none opacity-0' }}"
                                        :class="{ 'opacity-100': active === {{ $i }}, 'opacity-0 pointer-events-none': active !== {{ $i }} }"
                                        :style="active === {{ $i }} && zoom ? { transform: 'scale(1.9)', transformOrigin: ox + '% ' + oy + '%' } : {}"
                                        onerror="this.onerror=null;this.src='{{ $fallbackImage }}'"
                                    >
                                @endforeach

                                <div class="pointer-events-none absolute start-5 top-5 flex flex-col items-start gap-2">
                                    <x-sale.badge :product="$product" class="text-xs" />
                                </div>

                                @if(count($galleryImages) > 1)
                                    <!-- Arrows -->
                                    <button type="button" @click="go(active - 1)" aria-label="{{ __('product.page.previous_image') }}"
                                            class="absolute start-4 top-1/2 inline-flex h-11 w-11 -translate-y-1/2 items-center justify-center rounded-full bg-white/85 text-primary-800 shadow-soft backdrop-blur transition duration-300 hover:bg-white focus-visible:opacity-100 lg:opacity-0 lg:group-hover/stage:opacity-100">
                                        <svg class="h-5 w-5 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5"/></svg>
                                    </button>
                                    <button type="button" @click="go(active + 1)" aria-label="{{ __('product.page.next_image') }}"
                                            class="absolute end-4 top-1/2 inline-flex h-11 w-11 -translate-y-1/2 items-center justify-center rounded-full bg-white/85 text-primary-800 shadow-soft backdrop-blur transition duration-300 hover:bg-white focus-visible:opacity-100 lg:opacity-0 lg:group-hover/stage:opacity-100">
                                        <svg class="h-5 w-5 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5"/></svg>
                                    </button>
                                    <!-- Dots (phones) -->
                                    <div class="absolute inset-x-0 bottom-4 flex justify-center gap-1.5 lg:hidden" aria-hidden="true">
                                        @foreach($galleryImages as $i => $src)
                                            <span class="h-1.5 rounded-full bg-white/70 shadow transition-all duration-500" :class="active === {{ $i }} ? 'w-6 bg-white' : 'w-1.5'"></span>
                                        @endforeach
                                    </div>
                                    <p class="pointer-events-none absolute bottom-4 end-4 hidden rounded-full bg-white/80 px-3 py-1 text-[11px] text-primary-800/70 backdrop-blur transition-opacity duration-300 lg:block lg:group-hover/stage:opacity-0" aria-hidden="true">{{ __('product.page.zoom_hint') }}</p>
                                @endif
                            </div>

                            @if(count($galleryImages) > 1)
                                <!-- Thumbnails -->
                                <div class="flex gap-3 overflow-x-auto pb-1 [scrollbar-width:none] lg:w-20 lg:flex-col lg:overflow-visible lg:pb-0 [&::-webkit-scrollbar]:hidden">
                                    @foreach($galleryImages as $i => $src)
                                        <button type="button" @click="go({{ $i }})"
                                                data-image="{{ $src }}"
                                                :aria-current="(active === {{ $i }}).toString()"
                                                aria-label="{{ __('product.page.show_image', ['number' => $i + 1]) }}"
                                                class="relative aspect-[4/5] w-16 shrink-0 overflow-hidden rounded-2xl bg-sand-100 ring-offset-2 ring-offset-sand-50 transition duration-300 lg:w-full"
                                                :class="active === {{ $i }} ? 'ring-2 ring-primary-800' : 'opacity-70 hover:opacity-100'">
                                            <img src="{{ $src }}" alt="" loading="lazy" class="h-full w-full object-cover" onerror="this.onerror=null;this.src='{{ $fallbackImage }}'">
                                        </button>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endif
                </section>

                {{-- ============ BUY BOX ============ --}}
                <div class="lg:col-span-5 lg:col-start-8 lg:row-span-2 lg:row-start-1">
                    <div class="space-y-6 lg:sticky lg:top-24" @if($hasVariants) x-data="productOptions(@js($variantOptions))" @endif>
                        <div data-reveal="up" data-reveal-delay="100">
                            <div class="flex items-start justify-between gap-4">
                                <div class="min-w-0">
                                    @if($product->category)
                                        <a href="{{ r('products.index', ['category' => $product->category->slug]) }}" class="eyebrow transition hover:text-accent-600">{{ $product->category->display_name }}</a>
                                    @endif
                                    <h1 class="display-md mt-3 break-words"><bdi>{{ $product->name }}</bdi></h1>
                                </div>
                                <div class="flex flex-shrink-0 items-center gap-2 pt-1">
                                    <x-wishlist-button :product="$product" />
                                    <x-product-share :product="$product" variant="round" />
                                </div>
                            </div>

                            {{-- Rating: only once there are published reviews --}}
                            @if ($reviewCount > 0)
                                <a href="#reviews" class="mt-4 inline-flex w-fit items-center gap-2 text-sm">
                                    <x-stars :rating="$averageRating" size="w-4 h-4" />
                                    <span class="font-medium text-primary-800" dir="ltr">{{ number_format($averageRating, 1) }}</span>
                                    <span class="text-primary-800/60 underline decoration-primary-800/20 underline-offset-4">({{ trans_choice('reviews.count', $reviewCount, ['count' => $reviewCount]) }})</span>
                                </a>
                            @endif
                        </div>

                        <!-- Price -->
                        <div class="rounded-3xl border border-primary-800/5 bg-white/70 p-5 shadow-soft backdrop-blur" data-reveal="up" data-reveal-delay="150">
                            <div class="flex flex-wrap items-baseline gap-x-3 gap-y-1">
                                <p class="font-heading text-3xl md:text-4xl {{ $saleRunning ? 'text-accent-600' : 'text-primary-800' }}" @if($hasVariants) x-text="priceText" @endif>{{ $defaultPriceText }}</p>
                                @if ($hasVariants)
                                    <del x-show="wasText" @unless($defaultWasText) x-cloak @endunless class="text-lg text-primary-800/45"><span class="sr-only">{{ __('shop.sale.was') }}: </span><span x-text="wasText">{{ $defaultWasText }}</span></del>
                                @elseif ($defaultWasText)
                                    <x-sale.was :amount="$defaultWasText" class="text-lg" />
                                @endif
                                <x-sale.badge :product="$product" class="self-center" />
                            </div>

                            @if ($saleRunning && $product->sale_ends_at)
                                <p class="mt-2 text-sm font-medium text-accent-600">{{ __('shop.sale.ends', ['date' => $product->saleLastDay()->translatedFormat('j F Y')]) }}</p>
                            @endif

                            @if ($saleEndsAt)
                                <div x-data="{
                                        end: {{ $saleEndsAt->getTimestamp() * 1000 }},
                                        d: '00', h: '00', m: '00', s: '00', timer: null,
                                        tick() {
                                            const diff = Math.max(0, this.end - Date.now());
                                            const pad = (n) => String(n).padStart(2, '0');
                                            this.d = pad(Math.floor(diff / 864e5));
                                            this.h = pad(Math.floor(diff / 36e5) % 24);
                                            this.m = pad(Math.floor(diff / 6e4) % 60);
                                            this.s = pad(Math.floor(diff / 1e3) % 60);
                                            if (diff === 0) clearInterval(this.timer);
                                        },
                                    }"
                                    x-init="tick(); timer = setInterval(() => tick(), 1000)"
                                    x-cloak
                                    class="mt-4 flex flex-wrap items-center gap-3 border-t border-primary-800/5 pt-4">
                                    <span class="text-xs font-semibold uppercase tracking-[0.18em] text-primary-800/60 rtl:tracking-normal">{{ __('product.page.sale_ends_in') }}</span>
                                    <div class="flex gap-1.5" dir="ltr" role="timer" aria-live="off">
                                        @foreach(['d' => 'days', 'h' => 'hours', 'm' => 'minutes', 's' => 'seconds'] as $unit => $label)
                                            <span class="flex min-w-[3.25rem] flex-col items-center rounded-2xl bg-primary-800 px-2 py-1.5 text-sand-50">
                                                <span class="font-heading text-lg leading-none tabular-nums" x-text="{{ $unit }}">00</span>
                                                <span class="mt-0.5 text-[10px] text-sand-50/60">{{ __('product.page.' . $label) }}</span>
                                            </span>
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            <p class="mt-3 text-xs text-primary-800/60">
                                {{ __('shop.vat.price_note', ['rate' => \App\Support\Vat::rateLabel()]) }}
                                <a href="{{ r('faq') }}#faq-shipping" class="underline underline-offset-2 hover:text-accent-500">{{ __('shop.vat.shipping_link') }}</a>
                            </p>
                        </div>

                        @if(filled($product->short_description))
                            <p class="leading-relaxed text-primary-800/75" dir="auto" data-reveal="up" data-reveal-delay="200"><bdi>{{ $product->short_description }}</bdi></p>
                        @endif

                        <!-- Options: size & colour -->
                        @if($hasVariants)
                            <div class="space-y-6">
                                @if(!empty($variantOptions['sizes']))
                                    <div>
                                        <div class="mb-3 flex items-center justify-between gap-3">
                                            <p class="text-sm font-semibold text-primary-800">
                                                {{ __('product.size') }}<span x-show="size" x-cloak class="font-normal text-primary-800/60">: <span dir="ltr" x-text="size"></span></span>
                                            </p>
                                            @if($product->size_system === 'lengths' && $sizeGuide->isNotEmpty())
                                                <button type="button" x-data @click="$dispatch('open-modal', 'size-guide')" class="inline-flex items-center gap-1.5 text-xs font-semibold text-primary-800 underline decoration-oud-400 decoration-2 underline-offset-4 transition hover:text-accent-500">
                                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 7.5h18v9H3zM7 7.5v3m4-3v4.5m4-4.5v3m4-3v4.5"/></svg>
                                                    {{ __('size_guide.open') }}
                                                </button>
                                            @endif
                                        </div>
                                        <div class="flex flex-wrap gap-2" role="radiogroup" aria-label="{{ __('product.size') }}">
                                            <template x-for="option in sizes" :key="option">
                                                <button type="button" role="radio" :aria-checked="(size === option).toString()"
                                                        @click="size = (size === option ? null : option)"
                                                        {{-- Sold out stays selectable (struck through), to ask for an email when it is back. --}}
                                                        :class="[size === option ? 'border-primary-800 bg-primary-800 text-sand-50 shadow-soft' : 'border-primary-800/15 bg-white text-primary-800 hover:border-primary-800/50', sizeAvailable(option) ? '' : 'line-through decoration-1 ' + (size === option ? '' : 'opacity-50')]"
                                                        class="{{ $pill }}">
                                                    <span dir="ltr" x-text="option"></span>
                                                </button>
                                            </template>
                                        </div>
                                        @if($product->size_system === 'lengths')
                                            <p class="mt-3 text-xs text-primary-800/60">{{ __('product.size_hint_lengths') }}</p>
                                        @endif
                                    </div>
                                @endif

                                @if(!empty($variantOptions['colors']))
                                    <div>
                                        <p class="mb-3 text-sm font-semibold text-primary-800">
                                            {{ __('product.color') }}<span x-show="color" x-cloak class="font-normal text-primary-800/60">: <span x-text="colorName"></span></span>
                                        </p>
                                        <div class="flex flex-wrap gap-2" role="radiogroup" aria-label="{{ __('product.color') }}">
                                            <template x-for="option in colors" :key="option.key">
                                                <button type="button" role="radio" :aria-checked="(color === option.key).toString()"
                                                        :title="option.name"
                                                        @click="color = (color === option.key ? null : option.key)"
                                                        :class="[color === option.key ? 'border-primary-800 bg-white ring-1 ring-primary-800 shadow-soft' : 'border-primary-800/15 bg-white hover:border-primary-800/50', colorAvailable(option.key) || color === option.key ? '' : 'opacity-60 line-through decoration-1']"
                                                        class="{{ $pill }} ps-1.5 text-primary-800">
                                                    <span class="h-8 w-8 rounded-full border border-black/10 shadow-inner" :style="`background:${option.hex}`" aria-hidden="true"></span>
                                                    <span x-text="option.name"></span>
                                                </button>
                                            </template>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        @endif

                        <!-- Availability -->
                        @if($hasVariants)
                            <p x-show="selected" x-cloak class="inline-flex items-center gap-2 text-sm font-medium"
                               :class="selected && selected.stock > 0 ? 'text-emerald-700' : 'text-accent-600'">
                                <span class="h-2 w-2 rounded-full" :class="selected && selected.stock > 0 ? 'bg-emerald-500' : 'bg-accent-400'" aria-hidden="true"></span>
                                <span x-text="stockText"></span>
                            </p>
                        @elseif($product->stock > 0)
                            <p class="inline-flex items-center gap-2 text-sm font-medium text-emerald-700">
                                <span class="relative flex h-2 w-2" aria-hidden="true"><span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-60 motion-reduce:hidden"></span><span class="relative inline-flex h-2 w-2 rounded-full bg-emerald-500"></span></span>
                                {{ __('product.in_stock_available', ['count' => $product->stock]) }}
                            </p>
                        @else
                            <p class="inline-flex items-center gap-2 text-sm font-medium text-accent-600">
                                <span class="h-2 w-2 rounded-full bg-accent-400" aria-hidden="true"></span>
                                {{ __('product.out_of_stock') }}
                            </p>
                        @endif

                        <!-- Quantity + Actions -->
                        <div class="space-y-3">
                            <div class="flex items-stretch gap-3">
                                <!-- Quantity Selector (submitted with the add-to-cart form via form="") -->
                                <div class="inline-flex h-14 flex-shrink-0 items-center rounded-full border border-primary-800/15 bg-white">
                                    <button type="button" onclick="decrementQuantity()" aria-label="−" class="flex h-full w-11 items-center justify-center rounded-s-full text-primary-800 transition-colors hover:bg-sand-100">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M5 12h14"/></svg>
                                    </button>
                                    <input
                                        type="number"
                                        id="quantity"
                                        name="quantity"
                                        form="add-to-cart-form"
                                        value="1"
                                        min="1"
                                        max="{{ max(1, $product->stock) }}"
                                        @if($hasVariants) :max="maxQty" @endif
                                        aria-label="{{ __('product.quantity_label') }}"
                                        class="h-full w-10 border-0 bg-transparent p-0 text-center text-sm font-semibold text-primary-800 focus:ring-0 [appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none"
                                    >
                                    <button type="button" onclick="incrementQuantity()" aria-label="+" class="flex h-full w-11 items-center justify-center rounded-e-full text-primary-800 transition-colors hover:bg-sand-100">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M12 5v14M5 12h14"/></svg>
                                    </button>
                                </div>

                                <!-- Add to Cart Button -->
                                <form id="add-to-cart-form" action="{{ r('cart.store') }}" method="POST" class="min-w-0 flex-1">
                                    @csrf
                                    <input type="hidden" name="product_id" value="{{ $product->id }}">
                                    @if($hasVariants)
                                        <input type="hidden" name="variant_id" :value="selected ? selected.id : ''">
                                        <input type="hidden" id="selected-variant-label" :value="label">
                                    @endif
                                    <button
                                        type="submit"
                                        @disabled($product->stock <= 0)
                                        @if($hasVariants) :disabled="!canAdd" @endif
                                        class="btn-accent btn-lg btn-shine w-full px-5">
                                        <svg class="h-5 w-5 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5V6a3.75 3.75 0 1 0-7.5 0v4.5m11.356-1.993 1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 0 1-1.12-1.243l1.264-12A1.125 1.125 0 0 1 5.513 7.5h12.974c.576 0 1.059.435 1.119 1.007Z"/></svg>
                                        <span class="truncate" @if($hasVariants) x-text="buttonText" @endif>{{ $hasVariants ? __('product.choose_options') : ($product->stock > 0 ? __('product.add_to_cart') : __('product.out_of_stock')) }}</span>
                                    </button>
                                </form>
                            </div>

                            <!-- WhatsApp: secondary action -->
                            <x-whatsapp-buy-now :product="$product" :quantity="1" />
                        </div>

                        {{-- "Email me when it is back": sold-out product, or a sold-out size/colour. --}}
                        @if($hasVariants || $product->stock <= 0)
                            <div
                                x-data="{
                                    email: @js(auth()->user()?->email ?? ''),
                                    loading: false, done: false, message: '', error: '',
                                    async submit(variantId) {
                                        this.loading = true; this.error = '';
                                        try {
                                            const response = await fetch(@js(r('products.notify', $product)), {
                                                method: 'POST',
                                                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
                                                body: JSON.stringify({ email: this.email, variant_id: variantId }),
                                            });
                                            const data = await response.json().catch(() => ({}));
                                            if (response.ok) { this.done = true; this.message = data.message; }
                                            else { this.error = data.message || Object.values(data.errors || {})[0]?.[0] || @js(__('shop.add_failed')); }
                                        } catch (e) { this.error = @js(__('shop.add_failed')); }
                                        this.loading = false;
                                    },
                                }"
                                @if($hasVariants) x-show="selected && selected.stock <= 0" x-cloak x-effect="selected; done = false; message = ''; error = ''" @endif
                                class="relative space-y-3 overflow-hidden rounded-3xl border border-oud-300/60 bg-sand-100 p-5"
                            >
                                <p class="flex items-center gap-2 font-semibold text-primary-800">
                                    <svg class="h-5 w-5 text-oud-500" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0"/></svg>
                                    {{ __('product.notify.title') }}
                                </p>
                                <p class="text-sm text-primary-800/70" x-show="!done">{{ $hasVariants ? __('product.notify.text_variant') : __('product.notify.text') }}</p>
                                <form x-show="!done" @submit.prevent="submit({{ $hasVariants ? 'selected ? selected.id : null' : 'null' }})" class="flex flex-col gap-2 sm:flex-row">
                                    <label for="notify-email" class="sr-only">{{ __('product.notify.email_label') }}</label>
                                    <input id="notify-email" type="email" x-model="email" required maxlength="255" autocomplete="email" dir="ltr"
                                           placeholder="{{ __('product.notify.email_label') }}"
                                           class="field h-12 min-w-0 flex-1 rounded-full py-0">
                                    <button type="submit" :disabled="loading" class="btn-primary">{{ __('product.notify.button') }}</button>
                                </form>
                                <p x-show="error" x-text="error" x-cloak class="text-sm text-red-700" role="alert"></p>
                                <p x-show="done" x-text="message" x-cloak class="text-sm font-medium text-emerald-700" role="status"></p>
                                <p class="text-xs text-primary-800/60" x-show="!done">{{ __('product.notify.privacy') }} <a href="{{ r('privacy-policy') }}" class="underline underline-offset-2">→</a></p>
                            </div>
                        @endif

                        <!-- Trust badges -->
                        <ul class="grid grid-cols-2 gap-3 border-t border-primary-800/5 pt-6">
                            @foreach($trustBadges as $badge)
                                <li class="flex items-start gap-3 rounded-2xl p-1">
                                    <span class="inline-flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-full bg-sand-100 text-oud-600" aria-hidden="true">
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $badge['icon'] }}"/></svg>
                                    </span>
                                    <span class="min-w-0">
                                        <span class="block text-sm font-semibold text-primary-800">{{ $badge['title'] }}</span>
                                        <span class="block text-xs leading-snug text-primary-800/60">{{ $badge['text'] }}</span>
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>

                {{-- ============ DETAILS ACCORDION ============ --}}
                <div class="lg:col-span-7 lg:row-start-2">
                    <div class="divide-y divide-primary-800/10 border-y border-primary-800/10" data-reveal="up">
                        @php
                            $summaryClass = 'flex cursor-pointer list-none items-center justify-between gap-4 py-5 font-heading text-xl text-primary-800 transition hover:text-accent-500 [&::-webkit-details-marker]:hidden';
                            $chevron = '<span class="inline-flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-full border border-primary-800/10 transition duration-500 ease-out-expo group-open:rotate-45 group-open:bg-primary-800 group-open:text-sand-50" aria-hidden="true"><svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 5v14M5 12h14"/></svg></span>';
                        @endphp

                        <details class="group" open>
                            <summary class="{{ $summaryClass }}">{{ __('product.tab_description') }} {!! $chevron !!}</summary>
                            <div dir="auto" class="pb-6 text-start leading-relaxed text-primary-800/75">
                                {!! nl2br(e($product->long_description)) !!}
                            </div>
                        </details>

                        <details class="group">
                            <summary class="{{ $summaryClass }}">{{ __('product.tab_specifications') }} {!! $chevron !!}</summary>
                            <div class="pb-6">
                                @if($specifications->isEmpty())
                                    <p class="text-sm text-primary-800/60">{{ __('product.specifications_empty') }}</p>
                                @else
                                    <dl class="grid grid-cols-1 gap-x-8 sm:grid-cols-2">
                                        @foreach($specifications as $spec)
                                            <div class="flex items-baseline justify-between gap-4 border-b border-dashed border-primary-800/10 py-3">
                                                <dt class="text-sm text-primary-800/60">{{ trim((string) $spec['key']) }}</dt>
                                                <dd class="break-words text-end text-sm font-medium text-primary-800">{{ trim((string) $spec['value']) }}</dd>
                                            </div>
                                        @endforeach
                                    </dl>
                                @endif
                            </div>
                        </details>

                        <details class="group">
                            <summary class="{{ $summaryClass }}">{{ __('product.tab_shipping') }} {!! $chevron !!}</summary>
                            <div class="space-y-5 pb-6">
                                <div>
                                    <h3 class="mb-1 font-sans text-sm font-semibold text-primary-800">{{ __('product.shipping_title') }}</h3>
                                    <p class="text-sm leading-relaxed text-primary-800/70">{{ policy_text('product.shipping_info') }}</p>
                                </div>
                                <div>
                                    <h3 class="mb-1 font-sans text-sm font-semibold text-primary-800">{{ __('product.returns_title') }}</h3>
                                    <p class="text-sm leading-relaxed text-primary-800/70">{{ policy_text('product.returns_info') }}</p>
                                </div>
                                <a href="{{ r('shipping-returns') }}" class="link-arrow text-sm">
                                    {{ __('product.page.shipping_more') }}
                                    <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12l-7.5 7.5M21 12H3"/></svg>
                                </a>
                            </div>
                        </details>

                        @if($product->size_system === 'lengths')
                            <details class="group">
                                <summary class="{{ $summaryClass }}">{{ __('product.page.size_fit') }} {!! $chevron !!}</summary>
                                <div class="space-y-4 pb-6">
                                    <p class="text-sm leading-relaxed text-primary-800/70">{{ __('product.page.size_fit_text') }}</p>
                                    <div class="flex flex-wrap items-center gap-4">
                                        @if($sizeGuide->isNotEmpty())
                                            <button type="button" x-data @click="$dispatch('open-modal', 'size-guide')" class="btn-secondary btn-sm">{{ __('size_guide.open') }}</button>
                                        @endif
                                        <a href="{{ r('size-guide') }}" class="link-arrow text-sm">
                                            {{ __('product.page.size_fit_link') }}
                                            <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12l-7.5 7.5M21 12H3"/></svg>
                                        </a>
                                    </div>
                                </div>
                            </details>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Customer reviews: only published ones, only when there are any --}}
    @if ($reviewCount > 0)
        <section id="reviews" class="relative scroll-mt-24 overflow-hidden bg-sand-100 py-16 md:py-24" aria-labelledby="reviews-title">
            <div class="pattern-star pointer-events-none absolute inset-0 opacity-40 [mask-image:linear-gradient(to_bottom,transparent,#000_30%,#000_70%,transparent)]" aria-hidden="true"></div>
            <div class="container-x relative grid gap-10 lg:grid-cols-12">
                <div class="lg:col-span-4" data-reveal="up">
                    <p class="eyebrow">{{ __('product.page.reviews_eyebrow') }}</p>
                    <h2 id="reviews-title" class="display-md mt-4">{{ __('reviews.product.title') }}</h2>
                    <div class="mt-8 inline-flex items-center gap-5 rounded-3xl bg-white px-6 py-5 shadow-soft">
                        <p class="font-heading text-5xl text-primary-800" dir="ltr">{{ number_format($averageRating, 1) }}</p>
                        <div>
                            <x-stars :rating="$averageRating" />
                            <p class="mt-1 text-sm text-primary-800/60">{{ __('reviews.product.based_on', ['count' => trans_choice('reviews.count', $reviewCount, ['count' => $reviewCount])]) }}</p>
                        </div>
                    </div>
                    @if (\App\Support\Ai\Ai::on('review_summaries') && ($reviewSummary = \App\Support\Ai\Ai::text($product->review_summary)))
                        <div class="mt-6 rounded-3xl bg-white/70 p-5 ring-1 ring-primary-800/5">
                            <p class="text-sm font-semibold text-primary-800">{{ __('ai_tools.reviews.summary_title') }}</p>
                            <p class="mt-2 text-sm leading-relaxed text-primary-800/75">{{ $reviewSummary }}</p>
                            <p class="mt-3 text-[11px] text-primary-800/45">{{ __('ai_tools.reviews.summary_note') }}</p>
                        </div>
                    @endif
                </div>

                <ul class="grid gap-4 md:grid-cols-2 lg:col-span-8" data-reveal-stagger="80">
                    @foreach ($reviews as $review)
                        <li class="flex flex-col rounded-3xl bg-white p-6 shadow-soft" data-reveal="up">
                            <svg class="h-6 w-6 text-oud-300 rtl:-scale-x-100" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M4.583 17.321C3.553 16.227 3 15 3 13.011c0-3.5 2.457-6.637 6.03-8.188l.893 1.378c-3.335 1.804-3.987 4.145-4.247 5.621.537-.278 1.24-.375 1.929-.311 1.804.167 3.226 1.648 3.226 3.489a3.5 3.5 0 0 1-3.5 3.5c-1.073 0-2.099-.49-2.748-1.179zm10 0C13.553 16.227 13 15 13 13.011c0-3.5 2.457-6.637 6.03-8.188l.893 1.378c-3.335 1.804-3.987 4.145-4.247 5.621.537-.278 1.24-.375 1.929-.311 1.804.167 3.226 1.648 3.226 3.489a3.5 3.5 0 0 1-3.5 3.5c-1.073 0-2.099-.49-2.748-1.179z"/></svg>
                            @if (filled($review->comment))
                                <p class="mt-3 flex-1 whitespace-pre-line leading-relaxed text-primary-800/80" dir="auto">{{ $review->comment }}</p>
                            @endif
                            <div class="mt-5 flex flex-wrap items-center justify-between gap-3 border-t border-primary-800/5 pt-4">
                                <div>
                                    <p class="text-sm font-semibold text-primary-800"><bdi>{{ $review->author_name }}</bdi></p>
                                    <div class="mt-1 flex flex-wrap items-center gap-3">
                                        <x-stars :rating="$review->rating" size="w-3.5 h-3.5" />
                                        @if ($review->isVerified())
                                            <span class="inline-flex items-center gap-1 text-xs font-medium text-emerald-700">
                                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                                {{ __('reviews.product.verified') }}
                                            </span>
                                        @endif
                                    </div>
                                </div>
                                <time class="text-xs text-primary-800/50" datetime="{{ ($review->approved_at ?? $review->created_at)->toDateString() }}">{{ ($review->approved_at ?? $review->created_at)->copy()->locale(app()->getLocale())->isoFormat('D MMMM YYYY') }}</time>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    <!-- Related Products -->
    @if($relatedProducts && $relatedProducts->count() > 0)
        <section class="section-tight overflow-hidden" aria-labelledby="related-title">
            <div class="container-x">
                <div class="mb-10 flex flex-wrap items-end justify-between gap-4" data-reveal="up">
                    <div>
                        <p class="eyebrow">{{ __('product.page.related_eyebrow') }}</p>
                        <h2 id="related-title" class="display-md mt-4">{{ __('product.related_products_title') }}</h2>
                    </div>
                    <a href="{{ $product->category ? r('products.index', ['category' => $product->category->slug]) : r('products.index') }}" class="link-arrow text-sm">
                        {{ __('product.page.related_all') }}
                        <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12l-7.5 7.5M21 12H3"/></svg>
                    </a>
                </div>
                <div class="grid grid-cols-2 gap-x-4 gap-y-10 sm:gap-x-6 lg:grid-cols-4" data-reveal-stagger="80">
                    @foreach($relatedProducts as $relatedProduct)
                        <x-product-card :product="$relatedProduct" data-reveal="up" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <!-- JavaScript for Interactive Elements -->
    <script>
        // Quantity controls
        function incrementQuantity() {
            const input = document.getElementById('quantity');
            const max = parseInt(input.max);
            if (parseInt(input.value) < max) {
                input.value = parseInt(input.value) + 1;
            }
        }

        function decrementQuantity() {
            const input = document.getElementById('quantity');
            if (parseInt(input.value) > 1) {
                input.value = parseInt(input.value) - 1;
            }
        }

        function openWhatsAppChat(event, button) {
            if (!button || button.getAttribute('aria-disabled') === 'true') {
                event.preventDefault();
                return false;
            }

            const quantityInput = document.getElementById('quantity');
            let quantity = quantityInput ? parseInt(quantityInput.value, 10) : 1;
            if (!Number.isFinite(quantity) || quantity < 1) {
                quantity = 1;
            }

            const phoneNumber = button.dataset.whatsappNumber;
            if (!phoneNumber) {
                event.preventDefault();
                return false;
            }

            const productName = button.dataset.productName || '';
            const productPrice = button.dataset.productPrice || '0,00';
            const greetingLabel = button.dataset.labelGreeting || '';
            const productLabel = button.dataset.labelProduct || 'Product';
            const priceLabel = button.dataset.labelPrice || 'Price';
            const quantityLabel = button.dataset.labelQuantity || 'Quantity';
            const viewProductLabel = button.dataset.labelViewProduct || 'Product link:';
            const productUrl = window.location.href;

            // Chosen size/colour, if the product has them.
            const variantLabel = document.getElementById('selected-variant-label')?.value || '';
            const variantLine = variantLabel ? `*${@js(__('product.variant'))}:* ${variantLabel}\n` : '';
            const message = `*${greetingLabel}*\n\n*${productLabel}:* ${productName}\n${variantLine}*${priceLabel}:* €${productPrice}\n*${quantityLabel}:* ${quantity}\n\n${viewProductLabel}\n${productUrl}`;
            const whatsappUrl = `https://wa.me/${phoneNumber}?text=${encodeURIComponent(message)}`;

            window.open(whatsappUrl, '_blank', 'noopener,noreferrer');
            event.preventDefault();
            return false;
        }
    </script>
    {{-- Abaya size guide (opened from "Size guide" next to the sizes) --}}
    @if($sizeGuide->isNotEmpty())
        <x-modal name="size-guide" maxWidth="lg" focusable>
            <div class="space-y-5 bg-sand-50 p-6 sm:p-8">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="eyebrow">{{ __('size_guide.open') }}</p>
                        <h2 class="mt-2 font-heading text-2xl text-primary-800">{{ __('size_guide.title') }}</h2>
                    </div>
                    <button type="button" @click="$dispatch('close')" class="inline-flex h-10 w-10 items-center justify-center rounded-full text-primary-800/60 transition hover:bg-primary-800/5 hover:text-primary-800" aria-label="{{ __('size_guide.close') }}">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
                <p class="text-sm text-primary-800/70">{{ __('size_guide.intro') }}</p>

                <div class="overflow-hidden rounded-2xl border border-primary-800/5 bg-white">
                    <table class="w-full text-sm">
                        <thead class="bg-sand-100">
                            <tr class="text-primary-800/60">
                                <th scope="col" class="px-4 py-2.5 text-start font-medium">{{ __('size_guide.size') }}</th>
                                <th scope="col" class="px-4 py-2.5 text-start font-medium">{{ __('size_guide.length_cm') }}</th>
                                <th scope="col" class="px-4 py-2.5 text-start font-medium">{{ __('size_guide.height') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-primary-800/5">
                            @foreach($sizeGuide as $row)
                                @php $offered = in_array($row->size, $product->sizes ?? [], true); @endphp
                                <tr class="{{ $offered ? 'text-primary-800' : 'text-primary-800/35' }}">
                                    <td class="px-4 py-2.5 font-semibold"><bdi dir="ltr">{{ $row->size }}"</bdi></td>
                                    <td class="px-4 py-2.5"><bdi dir="ltr">{{ $row->lengthCm() ? $row->lengthCm() . ' cm' : '—' }}</bdi></td>
                                    <td class="px-4 py-2.5"><bdi dir="ltr">{{ $row->height_min }}–{{ $row->height_max }} cm</bdi></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <p class="text-xs text-primary-800/50">{{ __('size_guide.offered_note') }}</p>

                <div class="space-y-2 rounded-2xl bg-sand-100 p-5 text-sm text-primary-800/80">
                    <p class="font-semibold text-primary-800">{{ __('size_guide.how_title') }}</p>
                    <ol class="list-decimal space-y-1 ps-5">
                        <li>{{ __('size_guide.how_1') }}</li>
                        <li>{{ __('size_guide.how_2') }}</li>
                        <li>{{ __('size_guide.how_3') }}</li>
                    </ol>
                    <p>{{ __('size_guide.between') }}</p>
                </div>
            </div>
        </x-modal>
    @endif
</x-app-layout>
