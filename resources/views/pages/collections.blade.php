@php
    // One cover photo per category: the first active product that has an image.
    $covers = $categories->mapWithKeys(function ($category) {
        $product = $category->products()->with('images')->where('is_active', true)->latest('id')->first();
        $hasImage = $product && ($product->images->isNotEmpty() || filled($product->image_url));

        return [$category->id => $hasImage ? $product->primaryImageUrl() : null];
    });
    $gradients = [
        'from-primary-800 via-primary-700 to-accent-700',
        'from-accent-500 via-accent-400 to-oud-400',
        'from-oud-600 via-oud-500 to-sand-300',
        'from-primary-900 via-accent-800 to-oud-600',
    ];
@endphp
<x-app-layout :title="__('pages.collections.seo_title')" :description="__('pages.collections.seo_description')">
    {{-- Hero --}}
    <section class="relative isolate overflow-hidden bg-sand-100">
        <div class="absolute inset-0 -z-10 pattern-star opacity-60" aria-hidden="true"></div>
        <div class="absolute -start-24 -top-24 -z-10 h-96 w-96 rounded-full bg-accent-300/25 blur-3xl" aria-hidden="true"></div>
        <div class="grain" aria-hidden="true"></div>
        <div class="container-x section-tight">
            <div class="flex flex-col gap-8 md:flex-row md:items-end md:justify-between">
                <div class="max-w-2xl space-y-5 text-start">
                    <p class="eyebrow" data-reveal="up">{{ __('pages.collections.eyebrow') }}</p>
                    <h1 class="display-lg" data-split>{{ __('pages.collections.title') }}</h1>
                    <p class="lead" data-reveal="up" data-reveal-delay="150">{{ __('pages.collections.intro') }}</p>
                </div>
                <a href="{{ r('products.index') }}" class="link-arrow flex-shrink-0" data-reveal="up" data-reveal-delay="250">
                    {{ __('pages.collections.view_all') }}
                    <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6l6 6-6 6"/></svg>
                </a>
            </div>
        </div>
    </section>

    <section class="section-tight">
        <div class="container-x">
            @if ($categories->isEmpty())
                <div class="card mx-auto max-w-xl p-10 text-center" data-reveal="up">
                    <h2 class="font-heading text-2xl text-primary-800">{{ __('pages.collections.empty_title') }}</h2>
                    <p class="mt-2 text-primary-800/70">{{ __('pages.collections.empty_text') }}</p>
                    <a href="{{ r('products.index') }}" class="btn-primary mt-6">{{ __('pages.collections.view_all') }}</a>
                </div>
            @else
                <ul class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3" data-reveal-stagger="90">
                    @foreach ($categories as $category)
                        @php($cover = $covers[$category->id])
                        {{-- The first tile is larger on wide screens --}}
                        <li class="{{ $loop->first && $categories->count() > 2 ? 'lg:col-span-2 lg:row-span-2' : '' }}" data-reveal="up">
                            <a href="{{ r('products.index', ['category' => $category->slug]) }}"
                               class="group relative isolate flex h-full min-h-[22rem] overflow-hidden rounded-5xl shadow-soft transition-shadow duration-500 hover:shadow-lift {{ $loop->first && $categories->count() > 2 ? 'lg:min-h-[46rem]' : '' }}"
                               data-tilt data-tilt-max="6">
                                @if ($cover)
                                    <img src="{{ $cover }}" alt="" loading="{{ $loop->index < 3 ? 'eager' : 'lazy' }}" decoding="async"
                                         class="absolute inset-0 -z-10 h-full w-full object-cover transition-transform duration-[1.2s] ease-out-expo group-hover:scale-105">
                                @else
                                    <div class="absolute inset-0 -z-10 bg-gradient-to-br {{ $gradients[$loop->index % count($gradients)] }}" aria-hidden="true"></div>
                                    <div class="absolute inset-0 -z-10 pattern-star opacity-70 mix-blend-soft-light" aria-hidden="true"></div>
                                    <svg class="absolute -end-10 -top-10 -z-10 h-56 w-56 text-white/15 transition-transform duration-[1.5s] group-hover:rotate-45" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 1l3.2 7.8L23 12l-7.8 3.2L12 23l-3.2-7.8L1 12l7.8-3.2z"/></svg>
                                @endif
                                <div class="absolute inset-0 -z-10 bg-gradient-to-t from-primary-900/85 via-primary-900/25 to-transparent" aria-hidden="true"></div>
                                <span class="tilt-glare" aria-hidden="true"></span>

                                <div class="mt-auto flex w-full items-end justify-between gap-4 p-6 text-start sm:p-8" data-tilt-depth style="--depth: 36px">
                                    <div>
                                        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-oud-300 rtl:tracking-normal">
                                            {{ trans_choice('pages.collections.count', $category->products_count, ['count' => $category->products_count]) }}
                                        </p>
                                        <h2 class="mt-2 font-heading text-3xl text-white {{ $loop->first && $categories->count() > 2 ? 'md:text-5xl' : '' }}">{{ $category->display_name }}</h2>
                                    </div>
                                    <span class="inline-flex h-12 w-12 flex-shrink-0 items-center justify-center rounded-full bg-white/90 text-primary-800 transition duration-300 group-hover:bg-accent-400 group-hover:text-white">
                                        <svg class="h-5 w-5 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6l6 6-6 6"/></svg>
                                    </span>
                                </div>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </section>

    {{-- Guides --}}
    <section class="pb-20 md:pb-28">
        <div class="container-x grid gap-6 md:grid-cols-2">
            <a href="{{ r('bakhoor-guide') }}" class="group relative overflow-hidden rounded-5xl bg-primary-800 p-8 text-start text-primary-50 shadow-soft sm:p-10" data-reveal="up">
                <div class="absolute inset-0 pattern-star opacity-25" aria-hidden="true"></div>
                <div class="relative">
                    <p class="eyebrow text-oud-300">{{ __('pages.collections.guide_eyebrow') }}</p>
                    <h2 class="mt-3 font-heading text-2xl text-white group-hover:text-oud-300">{{ __('ui.nav.bakhoor_guide') }}</h2>
                    <p class="mt-2 text-sm text-primary-50/70">{{ __('pages.collections.bakhoor_text') }}</p>
                </div>
            </a>
            <a href="{{ r('size-guide') }}" class="group relative overflow-hidden rounded-5xl bg-white p-8 text-start shadow-soft sm:p-10" data-reveal="up" data-reveal-delay="100">
                <div class="absolute inset-0 pattern-star opacity-50" aria-hidden="true"></div>
                <div class="relative">
                    <p class="eyebrow">{{ __('pages.collections.guide_eyebrow') }}</p>
                    <h2 class="mt-3 font-heading text-2xl text-primary-800 group-hover:text-accent-500">{{ __('ui.nav.size_guide') }}</h2>
                    <p class="mt-2 text-sm text-primary-800/70">{{ __('pages.collections.size_text') }}</p>
                </div>
            </a>
        </div>
    </section>
</x-app-layout>
