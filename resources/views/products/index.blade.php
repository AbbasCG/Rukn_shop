@php
    $activeCategory = filled(request('category')) ? $categories->firstWhere('slug', request('category')) : null;

    // Current filters (without the page number), to build links that change one thing.
    $baseQuery = collect(request()->query())->except('page')->all();
    $shopUrl = fn (array $query) => r('products.index', $query);
    $without = function (string $key, ?string $value = null) use ($baseQuery, $shopUrl) {
        $query = $baseQuery;
        if ($value === null) {
            unset($query[$key]);
        } else {
            $query[$key] = array_values(array_filter((array) ($query[$key] ?? []), fn ($v) => $v !== $value));
            if ($query[$key] === []) {
                unset($query[$key]);
            }
        }

        return $shopUrl($query);
    };
    $withCategory = fn (?string $slug) => $shopUrl(array_filter(
        array_merge(collect($baseQuery)->except('category')->all(), ['category' => $slug]),
        fn ($v) => $v !== null && $v !== ''
    ));

    // Chips for every active filter, each with a link that removes it.
    $chips = [];
    if (is_string(request('q')) && filled(request('q'))) {
        $chips[] = ['label' => __('shop.catalog.search_chip', ['query' => request('q')]), 'url' => $without('q')];
    }
    if ($activeCategory) {
        $chips[] = ['label' => $activeCategory->display_name, 'url' => $without('category')];
    }
    if (is_numeric(request('min_price'))) {
        $chips[] = ['label' => __('shop.catalog.price_min', ['price' => money((float) request('min_price'))]), 'url' => $without('min_price')];
    }
    if (is_numeric(request('max_price'))) {
        $chips[] = ['label' => __('shop.catalog.price_max', ['price' => money((float) request('max_price'))]), 'url' => $without('max_price')];
    }
    foreach ($selectedSizes as $size) {
        $chips[] = ['label' => __('shop.filter_size') . ': ' . $size, 'url' => $without('sizes', $size), 'ltr' => true];
    }
    foreach ($selectedColors as $color) {
        $chips[] = ['label' => $colorOptions[mb_strtolower($color)]['name'] ?? $color, 'url' => $without('colors', $color)];
    }
    $hasFilters = request('q') || request('category') || request('min_price') || request('max_price') || $selectedSizes || $selectedColors;
    $activeFilterCount = collect([request('category'), request('min_price'), request('max_price')])->filter()->count() + count($selectedSizes) + count($selectedColors);
@endphp
<x-app-layout
    :title="$activeCategory?->display_name ?? __('seo.shop_title')"
    :description="$activeCategory
        ? policy_text('seo.category_description', ['category' => $activeCategory->display_name])
        : policy_text('seo.shop_description')"
>
    <div x-data="{
            filtersOpen: false,
            min: @js(is_scalar(request('min_price')) ? (string) request('min_price') : ''),
            max: @js(is_scalar(request('max_price')) ? (string) request('max_price') : ''),
            openFilters() { this.filtersOpen = true; setTimeout(() => document.getElementById('filter-close')?.focus(), 50); },
            closeFilters() { this.filtersOpen = false; this.$nextTick(() => this.$refs.filterButton?.focus()); },
        }"
        x-effect="document.documentElement.style.overflow = filtersOpen ? 'hidden' : ''"
    >
        {{-- A) EDITORIAL HEADER BAND --}}
        <header class="relative overflow-hidden border-b border-primary-800/5 bg-sand-100">
            <div class="pattern-star pointer-events-none absolute inset-0 opacity-60 [mask-image:linear-gradient(to_bottom,#000,transparent_85%)]" aria-hidden="true"></div>
            <div class="grain" aria-hidden="true"></div>
            {{-- Arch outline, a quiet nod to the arched doorways --}}
            <svg class="pointer-events-none absolute -bottom-24 end-[-4rem] hidden h-[26rem] w-[18rem] text-oud-400/30 md:block" viewBox="0 0 180 260" fill="none" aria-hidden="true">
                <path d="M10 260V95C10 48 46 10 90 10s80 38 80 85v165" stroke="currentColor" stroke-width="1.2"/>
                <path d="M30 260V100c0-36 27-66 60-66s60 30 60 66v160" stroke="currentColor" stroke-width="1.2"/>
                <path d="M90 52l5 13 13 5-13 5-5 13-5-13-13-5 13-5z" fill="currentColor"/>
            </svg>

            <div class="container-x relative pb-10 pt-10 md:pb-14 md:pt-16">
                <nav aria-label="Breadcrumb" class="mb-6 text-xs text-primary-800/60" data-reveal="up">
                    <ol class="flex flex-wrap items-center gap-2">
                        <li><a href="{{ r('home') }}" class="transition hover:text-accent-500">{{ __('product.breadcrumb_home') }}</a></li>
                        <li aria-hidden="true" class="text-oud-500">/</li>
                        @if($activeCategory)
                            <li><a href="{{ r('products.index') }}" class="transition hover:text-accent-500">{{ __('product.breadcrumb_products') }}</a></li>
                            <li aria-hidden="true" class="text-oud-500">/</li>
                            <li aria-current="page" class="font-medium text-primary-800">{{ $activeCategory->display_name }}</li>
                        @else
                            <li aria-current="page" class="font-medium text-primary-800">{{ __('product.breadcrumb_products') }}</li>
                        @endif
                    </ol>
                </nav>

                <div class="grid gap-6 md:grid-cols-12 md:items-end">
                    <div class="md:col-span-8">
                        <p class="eyebrow" data-reveal="up">{{ __('shop.catalog.eyebrow') }}</p>
                        <h1 class="display-lg mt-4" data-split>{{ $activeCategory?->display_name ?? __('shop.shop_title') }}</h1>
                        <p class="lead mt-5 max-w-2xl" data-reveal="up" data-reveal-delay="150">{{ __('shop.catalog.intro') }}</p>
                    </div>
                    <div class="hidden md:col-span-4 md:block md:text-end" data-reveal="up" data-reveal-delay="250">
                        <p class="font-heading text-4xl text-primary-800 md:text-5xl" dir="ltr">{{ $products->total() }}</p>
                        <p class="mt-1 text-sm text-primary-800/60">{{ trans_choice('shop.catalog.count', $products->total(), ['count' => $products->total()]) }}</p>
                    </div>
                </div>

                {{-- Category pills (scroll sideways on small screens) --}}
                @if($categories->isNotEmpty())
                    <nav aria-label="{{ __('shop.catalog.categories') }}" class="-mx-4 mt-8 sm:mx-0" data-reveal="up" data-reveal-delay="300">
                        <ul class="flex gap-2 overflow-x-auto px-4 pb-1 [scrollbar-width:none] sm:flex-wrap sm:px-0 [&::-webkit-scrollbar]:hidden">
                            <li class="shrink-0">
                                <a href="{{ $withCategory(null) }}" @if(! $activeCategory) aria-current="page" @endif
                                   class="inline-flex h-10 items-center rounded-full border px-5 text-sm font-medium transition duration-300 {{ $activeCategory ? 'border-primary-800/10 bg-white/70 text-primary-800 hover:border-primary-800/40 hover:bg-white' : 'border-primary-800 bg-primary-800 text-sand-50' }}">
                                    {{ __('shop.catalog.all') }}
                                </a>
                            </li>
                            @foreach($categories as $category)
                                @php $isActive = $activeCategory && $activeCategory->is($category); @endphp
                                <li class="shrink-0">
                                    <a href="{{ $withCategory($category->slug) }}" @if($isActive) aria-current="page" @endif
                                       class="inline-flex h-10 items-center rounded-full border px-5 text-sm font-medium transition duration-300 {{ $isActive ? 'border-primary-800 bg-primary-800 text-sand-50' : 'border-primary-800/10 bg-white/70 text-primary-800 hover:border-primary-800/40 hover:bg-white' }}">
                                        {{ $category->display_name }}
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </nav>
                @endif
            </div>
        </header>

        {{-- B) STICKY TOOLBAR: search, filters, sort --}}
        <div class="sticky top-16 z-30 border-b border-primary-800/5 bg-sand-50/85 backdrop-blur-xl">
            <div class="container-x flex flex-wrap items-center gap-3 py-3">
                <!-- Search -->
                <form method="GET" action="{{ r('products.index') }}" class="order-3 w-full sm:order-1 sm:w-auto sm:flex-1" role="search"
                      x-data="searchSuggest({ url: @js(r('search.suggest')), initial: @js((string) request('q')) })"
                      @click.outside="open = false" @keydown.escape="open = false">
                    <label for="q" class="sr-only">{{ __('shop.search_products') }}</label>
                    <div class="relative">
                        <input
                            id="q"
                            type="text"
                            name="q"
                            value="{{ request('q') }}"
                            x-model="q" @input.debounce.250ms="fetchSuggestions()" @focus="open = items.length > 0"
                            @keydown.arrow-down.prevent="move(1)" @keydown.arrow-up.prevent="move(-1)" @keydown.enter="choose($event)"
                            autocomplete="off" role="combobox" aria-autocomplete="list" aria-controls="search-suggestions" :aria-expanded="open.toString()"
                            placeholder="{{ __('shop.search_placeholder') }}"
                            class="h-11 w-full rounded-full border-primary-800/10 bg-white ps-11 pe-4 text-sm text-primary-800 shadow-sm placeholder:text-primary-800/40 transition focus:border-accent-400 focus:ring-4 focus:ring-accent-400/15"
                        />
                        <svg class="pointer-events-none absolute start-4 top-1/2 h-5 w-5 -translate-y-1/2 text-primary-800/40" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                        {{-- Suggestions while typing --}}
                        <div x-show="open" x-cloak id="search-suggestions" role="listbox"
                             x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 -translate-y-1" x-transition:enter-end="opacity-100 translate-y-0"
                             class="absolute z-40 mt-2 w-full overflow-hidden rounded-3xl border border-primary-800/5 bg-white p-2 shadow-lift">
                            <p x-show="corrected" class="px-3 pb-1 pt-2 text-xs text-primary-800/60">{{ __('shop.search_did_you_mean') }} <span class="font-semibold text-primary-800" x-text="corrected"></span></p>
                            <template x-for="(item, i) in items" :key="item.url">
                                <a :href="item.url" role="option" :aria-selected="(i === active).toString()"
                                   :class="i === active ? 'bg-sand-100' : ''"
                                   class="flex items-center gap-3 rounded-2xl px-3 py-2 transition hover:bg-sand-100">
                                    <img :src="item.image" alt="" class="h-14 w-11 flex-shrink-0 rounded-xl bg-sand-100 object-cover" loading="lazy" onerror="this.onerror=null;this.src='{{ asset(\App\Models\Product::FALLBACK_IMAGE) }}'">
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate text-sm font-medium text-primary-800" x-text="item.name"></span>
                                        <span class="block text-xs text-primary-800/60" x-text="item.price"></span>
                                    </span>
                                </a>
                            </template>
                            <button type="submit" class="mt-1 block w-full rounded-2xl border-t border-primary-800/5 px-3 py-2.5 text-start text-sm font-semibold text-accent-500 transition hover:bg-sand-100">{{ __('shop.search_all_results') }}</button>
                        </div>
                    </div>
                    @if(request('category'))
                        <input type="hidden" name="category" value="{{ request('category') }}">
                    @endif
                    @if(request('min_price'))
                        <input type="hidden" name="min_price" value="{{ request('min_price') }}">
                    @endif
                    @if(request('max_price'))
                        <input type="hidden" name="max_price" value="{{ request('max_price') }}">
                    @endif
                    @if(request('sort'))
                        <input type="hidden" name="sort" value="{{ request('sort') }}">
                    @endif
                    @foreach($selectedSizes as $size)
                        <input type="hidden" name="sizes[]" value="{{ $size }}">
                    @endforeach
                    @foreach($selectedColors as $color)
                        <input type="hidden" name="colors[]" value="{{ $color }}">
                    @endforeach
                </form>

                <!-- Filters button -->
                <button
                    type="button"
                    x-ref="filterButton"
                    @click="openFilters()"
                    :aria-expanded="filtersOpen.toString()"
                    aria-controls="filter-drawer"
                    class="order-1 inline-flex h-11 items-center gap-2 rounded-full border border-primary-800/10 bg-white px-5 text-sm font-medium text-primary-800 shadow-sm transition hover:border-primary-800/40 sm:order-2"
                >
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6h9.75M10.5 6a1.5 1.5 0 1 1-3 0m3 0a1.5 1.5 0 1 0-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m-9.75 0h9.75"/>
                    </svg>
                    {{ __('shop.filters') }}
                    @if($activeFilterCount > 0)
                        <span class="inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-accent-400 px-1 text-[11px] font-bold text-white">{{ $activeFilterCount }}</span>
                    @endif
                </button>

                <!-- Sort -->
                <form method="GET" action="{{ r('products.index') }}" class="order-2 ms-auto flex items-center gap-2 sm:order-3 sm:ms-0">
                    <label for="sort" class="hidden text-sm text-primary-800/60 lg:block">{{ __('shop.catalog.sort_by') }}</label>
                    <select
                        id="sort"
                        name="sort"
                        onchange="this.form.submit()"
                        class="h-11 max-w-[11.5rem] rounded-full border-primary-800/10 bg-white py-0 text-sm sm:max-w-none font-medium text-primary-800 shadow-sm transition focus:border-accent-400 focus:ring-4 focus:ring-accent-400/15"
                    >
                        <option value="newest" {{ request('sort', 'newest') === 'newest' ? 'selected' : '' }}>{{ __('shop.sort_newest') }}</option>
                        <option value="price_low" {{ request('sort') === 'price_low' ? 'selected' : '' }}>{{ __('shop.sort_price_low') }}</option>
                        <option value="price_high" {{ request('sort') === 'price_high' ? 'selected' : '' }}>{{ __('shop.sort_price_high') }}</option>
                        <option value="popular" {{ request('sort') === 'popular' ? 'selected' : '' }}>{{ __('shop.sort_popular') }}</option>
                        <option value="name" {{ request('sort') === 'name' ? 'selected' : '' }}>{{ __('shop.sort_name') }}</option>
                    </select>
                    <noscript><button type="submit" class="btn-secondary btn-sm">{{ __('shop.apply_filters') }}</button></noscript>
                    @if(request('q'))
                        <input type="hidden" name="q" value="{{ request('q') }}">
                    @endif
                    @if(request('category'))
                        <input type="hidden" name="category" value="{{ request('category') }}">
                    @endif
                    @if(request('min_price'))
                        <input type="hidden" name="min_price" value="{{ request('min_price') }}">
                    @endif
                    @if(request('max_price'))
                        <input type="hidden" name="max_price" value="{{ request('max_price') }}">
                    @endif
                    @foreach($selectedSizes as $size)
                        <input type="hidden" name="sizes[]" value="{{ $size }}">
                    @endforeach
                    @foreach($selectedColors as $color)
                        <input type="hidden" name="colors[]" value="{{ $color }}">
                    @endforeach
                </form>
            </div>
        </div>

        {{-- C) FILTER DRAWER (slides in from the side) --}}
        <template x-teleport="body">
            <div x-show="filtersOpen" x-cloak class="fixed inset-0 z-[65]" @keydown.escape.window="filtersOpen && closeFilters()">
                <div x-show="filtersOpen" x-transition.opacity.duration.300ms class="absolute inset-0 bg-primary-900/40 backdrop-blur-sm" @click="closeFilters()" aria-hidden="true"></div>
                <div
                    id="filter-drawer"
                    x-show="filtersOpen"
                    x-transition:enter="transition ease-out-expo duration-500"
                    x-transition:enter-start="ltr:translate-x-full rtl:-translate-x-full"
                    x-transition:enter-end="translate-x-0"
                    x-transition:leave="transition ease-in duration-200"
                    x-transition:leave-start="translate-x-0"
                    x-transition:leave-end="ltr:translate-x-full rtl:-translate-x-full"
                    role="dialog" aria-modal="true" aria-labelledby="filter-drawer-title"
                    class="absolute inset-y-0 end-0 flex w-full max-w-md flex-col bg-sand-50 shadow-lift"
                >
                    <form method="GET" action="{{ r('products.index') }}" class="flex h-full flex-col">
                        <div class="flex items-center justify-between border-b border-primary-800/5 px-6 py-5">
                            <h2 id="filter-drawer-title" class="font-heading text-2xl text-primary-800">{{ __('shop.filters') }}</h2>
                            <button type="button" id="filter-close" @click="closeFilters()" class="inline-flex h-10 w-10 items-center justify-center rounded-full text-primary-800/60 transition hover:bg-primary-800/5 hover:text-primary-800" aria-label="{{ __('shop.catalog.close_filters') }}">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>

                        <div class="flex-1 space-y-8 overflow-y-auto px-6 py-6">
                            <!-- Category -->
                            <div>
                                <label for="category" class="field-label">{{ __('shop.filter_category') }}</label>
                                <select id="category" name="category" class="field">
                                    <option value="">{{ __('shop.filter_all_categories') }}</option>
                                    @foreach($categories as $category)
                                        <option value="{{ $category->slug }}" {{ request('category') === $category->slug ? 'selected' : '' }}>
                                            {{ $category->display_name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- Price -->
                            <fieldset>
                                <legend class="field-label">{{ __('shop.catalog.price') }}</legend>
                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label for="min_price" class="mb-1 block text-xs text-primary-800/60">{{ __('shop.filter_min_price') }}</label>
                                        <input type="number" id="min_price" name="min_price" x-model="min" min="0" step="0.01" placeholder="0.00" inputmode="decimal" class="field" />
                                    </div>
                                    <div>
                                        <label for="max_price" class="mb-1 block text-xs text-primary-800/60">{{ __('shop.filter_max_price') }}</label>
                                        <input type="number" id="max_price" name="max_price" x-model="max" min="0" step="0.01" placeholder="1000.00" inputmode="decimal" class="field" />
                                    </div>
                                </div>
                            </fieldset>

                            {{-- Size & colour: products that have it in stock --}}
                            @if($sizeOptions->isNotEmpty())
                                <fieldset>
                                    <legend class="field-label">{{ __('shop.filter_size') }}</legend>
                                    <div class="flex flex-wrap gap-2">
                                        @foreach($sizeOptions as $size)
                                            <label class="cursor-pointer">
                                                <input type="checkbox" name="sizes[]" value="{{ $size }}" class="peer sr-only" @checked(in_array($size, $selectedSizes, true))>
                                                <span dir="ltr" class="inline-flex h-11 min-w-12 items-center justify-center rounded-full border border-primary-800/15 bg-white px-4 text-sm font-medium text-primary-800 transition hover:border-primary-800/50 peer-checked:border-primary-800 peer-checked:bg-primary-800 peer-checked:text-sand-50 peer-focus-visible:ring-2 peer-focus-visible:ring-accent-400/60">{{ $size }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                </fieldset>
                            @endif
                            @if($colorOptions->isNotEmpty())
                                <fieldset>
                                    <legend class="field-label">{{ __('shop.filter_color') }}</legend>
                                    <div class="flex flex-wrap gap-2">
                                        @foreach($colorOptions as $value => $color)
                                            <label class="cursor-pointer">
                                                <input type="checkbox" name="colors[]" value="{{ $value }}" class="peer sr-only" @checked(in_array($value, array_map('mb_strtolower', $selectedColors), true))>
                                                <span class="inline-flex h-11 items-center gap-2 rounded-full border border-primary-800/15 bg-white pe-4 ps-2 text-sm font-medium text-primary-800 transition hover:border-primary-800/50 peer-checked:border-primary-800 peer-checked:ring-1 peer-checked:ring-primary-800 peer-focus-visible:ring-2 peer-focus-visible:ring-accent-400/60">
                                                    <span class="h-7 w-7 rounded-full border border-black/10 shadow-inner" style="background: {{ $color['hex'] }}" aria-hidden="true"></span>
                                                    <bdi>{{ $color['name'] }}</bdi>
                                                </span>
                                            </label>
                                        @endforeach
                                    </div>
                                </fieldset>
                            @endif

                            @if(request('q'))
                                <input type="hidden" name="q" value="{{ request('q') }}">
                            @endif
                            @if(request('sort'))
                                <input type="hidden" name="sort" value="{{ request('sort') }}">
                            @endif
                        </div>

                        <!-- Apply & reset -->
                        <div class="flex items-center gap-3 border-t border-primary-800/5 bg-white/60 px-6 py-4">
                            <a href="{{ r('products.index') }}" class="btn-ghost">{{ __('shop.reset') }}</a>
                            <button type="submit" class="btn-primary flex-1">{{ __('shop.apply_filters') }}</button>
                        </div>
                    </form>
                </div>
            </div>
        </template>

        <section class="container-x pb-20 pt-8 md:pb-28" aria-labelledby="results-heading">
            <h2 id="results-heading" class="sr-only">{{ __('shop.catalog.results') }}</h2>

            {{-- D) RESULTS LINE + ACTIVE FILTER CHIPS --}}
            <div class="mb-8 flex flex-col gap-4">
                <p class="text-sm text-primary-800/60">
                    {{ __('shop.showing') }} <span class="font-semibold text-primary-800" dir="ltr">{{ $products->firstItem() ?? 0 }}–{{ $products->lastItem() ?? 0 }}</span> {{ __('shop.of') }} <span class="font-semibold text-primary-800">{{ $products->total() }}</span> {{ __('shop.products') }}
                    @if(request('q') && ($aiSearch ?? false))
                        <span class="mt-1 block">{{ __('ai_tools.search.note', ['query' => request('q')]) }}</span>
                    @endif
                    @if(request('q') && $correctedQuery)
                        <span class="mt-1 block">{{ __('shop.search_corrected', ['query' => request('q')]) }} <span class="font-semibold text-primary-800">{{ $correctedQuery }}</span></span>
                    @endif
                </p>

                @if($chips)
                    <div class="flex flex-wrap items-center gap-2" role="group" aria-label="{{ __('shop.catalog.active_filters') }}">
                        @foreach($chips as $chip)
                            <a href="{{ $chip['url'] }}" class="group inline-flex h-9 items-center gap-2 rounded-full border border-primary-800/10 bg-white ps-4 pe-2 text-xs font-medium text-primary-800 shadow-sm transition hover:border-accent-400/60"
                               aria-label="{{ __('shop.catalog.remove_filter', ['filter' => $chip['label']]) }}">
                                <bdi @if(!empty($chip['ltr'])) dir="ltr" @endif>{{ $chip['label'] }}</bdi>
                                <span class="inline-flex h-5 w-5 items-center justify-center rounded-full bg-sand-100 text-primary-800/60 transition group-hover:bg-accent-400 group-hover:text-white" aria-hidden="true">
                                    <svg class="h-3 w-3" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                </span>
                            </a>
                        @endforeach
                        @if($hasFilters)
                            <a href="{{ r('products.index') }}" class="ms-1 text-xs font-semibold text-accent-500 underline-offset-4 transition hover:underline">{{ __('shop.clear_all_filters') }}</a>
                        @endif
                    </div>
                @endif
            </div>

            {{-- E) PRODUCTS GRID / EMPTY STATE --}}
            @if($products->count() === 0)
                <div class="relative overflow-hidden rounded-5xl border border-primary-800/5 bg-white px-6 py-16 text-center shadow-soft md:px-12 md:py-20" data-reveal="zoom">
                    <div class="pattern-star pointer-events-none absolute inset-0 opacity-50 [mask-image:radial-gradient(circle_at_center,#000,transparent_70%)]" aria-hidden="true"></div>
                    <div class="relative mx-auto max-w-lg">
                        <svg class="mx-auto h-28 w-20 text-oud-400" viewBox="0 0 80 112" fill="none" aria-hidden="true">
                            <path d="M4 112V40C4 20 20 4 40 4s36 16 36 36v72" stroke="currentColor" stroke-width="1.5"/>
                            <path d="M40 34l4 10 10 4-10 4-4 10-4-10-10-4 10-4z" fill="currentColor" class="text-accent-400"/>
                            <path d="M20 112V72m40 40V72" stroke="currentColor" stroke-width="1.2" stroke-dasharray="2 4"/>
                        </svg>
                        <h2 class="display-md mt-6 text-3xl">{{ __('shop.no_products_found') }}</h2>
                        <p class="mt-3 text-primary-800/70">{{ __('shop.no_products_message') }}</p>
                        <div class="mt-8 flex flex-col items-center justify-center gap-3 sm:flex-row">
                            @if(request()->hasAny(['q', 'category', 'min_price', 'max_price', 'sizes', 'colors']))
                                <a href="{{ r('products.index') }}" class="btn-primary">{{ __('shop.clear_filters') }}</a>
                            @endif
                            <a href="{{ r('products.index') }}" class="btn-secondary">{{ __('shop.back_to_shop') }}</a>
                        </div>
                        @if($categories->isNotEmpty())
                            <p class="mt-10 text-sm text-primary-800/60">{{ __('shop.catalog.empty_browse') }}</p>
                            <ul class="mt-3 flex flex-wrap justify-center gap-2">
                                @foreach($categories as $category)
                                    <li><a href="{{ r('products.index', ['category' => $category->slug]) }}" class="chip h-9 px-4 text-sm transition hover:border-primary-800/40">{{ $category->display_name }}</a></li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                </div>
            @else
                <div class="grid grid-cols-2 gap-x-4 gap-y-10 sm:gap-x-6 md:grid-cols-3 lg:grid-cols-4 lg:gap-y-14" data-reveal-stagger="70">
                    @foreach($products as $product)
                        <x-product-card :product="$product" data-reveal="up" />
                    @endforeach
                </div>

                {{-- F) PAGINATION --}}
                @if($products->hasPages())
                    @php
                        $current = $products->currentPage();
                        $last = $products->lastPage();
                        $pages = collect([1, $last, $current - 1, $current, $current + 1])
                            ->filter(fn ($p) => $p >= 1 && $p <= $last)->unique()->sort()->values();
                    @endphp
                    <nav class="mt-16 flex items-center justify-center gap-2" aria-label="{{ __('shop.catalog.pagination') }}">
                        @if($products->onFirstPage())
                            <span class="inline-flex h-11 w-11 items-center justify-center rounded-full border border-primary-800/5 text-primary-800/30" aria-hidden="true">
                                <svg class="h-4 w-4 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5"/></svg>
                            </span>
                        @else
                            <a href="{{ $products->previousPageUrl() }}" rel="prev" class="inline-flex h-11 w-11 items-center justify-center rounded-full border border-primary-800/10 bg-white text-primary-800 shadow-sm transition hover:border-primary-800/40" aria-label="{{ __('shop.catalog.previous') }}">
                                <svg class="h-4 w-4 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5"/></svg>
                            </a>
                        @endif

                        @foreach($pages as $i => $page)
                            @if($i > 0 && $page - $pages[$i - 1] > 1)
                                <span class="px-1 text-primary-800/40" aria-hidden="true">…</span>
                            @endif
                            @if($page === $current)
                                <span class="inline-flex h-11 min-w-11 items-center justify-center rounded-full bg-primary-800 px-3 text-sm font-semibold text-sand-50" aria-current="page">{{ $page }}</span>
                            @else
                                <a href="{{ $products->url($page) }}" class="inline-flex h-11 min-w-11 items-center justify-center rounded-full px-3 text-sm font-medium text-primary-800 transition hover:bg-white hover:shadow-sm" aria-label="{{ __('shop.catalog.page', ['page' => $page]) }}">{{ $page }}</a>
                            @endif
                        @endforeach

                        @if($products->hasMorePages())
                            <a href="{{ $products->nextPageUrl() }}" rel="next" class="inline-flex h-11 w-11 items-center justify-center rounded-full border border-primary-800/10 bg-white text-primary-800 shadow-sm transition hover:border-primary-800/40" aria-label="{{ __('shop.catalog.next') }}">
                                <svg class="h-4 w-4 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5"/></svg>
                            </a>
                        @else
                            <span class="inline-flex h-11 w-11 items-center justify-center rounded-full border border-primary-800/5 text-primary-800/30" aria-hidden="true">
                                <svg class="h-4 w-4 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5"/></svg>
                            </span>
                        @endif
                    </nav>
                @endif
            @endif
        </section>
    </div>
</x-app-layout>
