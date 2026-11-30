<x-app-layout :title="__('wishlist.title')" :noindex="true">
    <header class="relative overflow-hidden border-b border-primary-800/5 bg-sand-100">
        <div class="pattern-star pointer-events-none absolute inset-0 opacity-50 [mask-image:linear-gradient(to_bottom,#000,transparent_85%)]" aria-hidden="true"></div>
        <div class="grain" aria-hidden="true"></div>
        <div class="container-x relative py-12 md:py-16">
            <div class="flex flex-wrap items-end justify-between gap-6">
                <div class="max-w-2xl">
                    <p class="eyebrow" data-reveal="up">{{ __('wishlist.eyebrow') }}</p>
                    <h1 class="display-lg mt-4" data-split>{{ __('wishlist.title') }}</h1>
                    <p class="mt-4 text-primary-800/70" data-reveal="up" data-reveal-delay="150">
                        @guest
                            {{ __('wishlist.guest_note') }}
                            <a href="{{ r('login') }}" class="font-semibold text-primary-800 underline decoration-oud-400 decoration-2 underline-offset-4 transition hover:text-accent-500">{{ __('wishlist.login') }}</a>
                        @else
                            {{ __('wishlist.subtitle') }}
                        @endguest
                    </p>
                </div>
                @if ($products->isNotEmpty())
                    <p class="chip h-9 px-4 text-sm" data-reveal="up" data-reveal-delay="200">
                        <svg class="h-4 w-4 fill-accent-400 text-accent-400" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12z"/></svg>
                        {{ trans_choice('wishlist.count', $products->count(), ['count' => $products->count()]) }}
                    </p>
                @endif
            </div>
        </div>
    </header>

    <section class="container-x min-h-[50vh] py-12 md:py-16">
        @if ($products->isEmpty())
            <div class="relative mx-auto max-w-2xl overflow-hidden rounded-5xl border border-primary-800/5 bg-white px-6 py-16 text-center shadow-soft md:px-12" data-reveal="zoom">
                <div class="pattern-star pointer-events-none absolute inset-0 opacity-50 [mask-image:radial-gradient(circle_at_center,#000,transparent_70%)]" aria-hidden="true"></div>
                <div class="relative">
                    <span class="mx-auto flex h-20 w-20 items-center justify-center rounded-full bg-sand-100 text-accent-400 ring-8 ring-sand-50" aria-hidden="true">
                        <svg class="h-9 w-9 animate-float motion-reduce:animate-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12z"/></svg>
                    </span>
                    <h2 class="mt-6 font-heading text-3xl text-primary-800">{{ __('wishlist.empty') }}</h2>
                    <p class="mx-auto mt-3 max-w-md text-primary-800/70">{{ __('wishlist.empty_hint') }}</p>
                    <div class="mt-8 flex flex-col items-center justify-center gap-3 sm:flex-row">
                        <a href="{{ r('products.index') }}" class="btn-accent btn-shine">{{ __('wishlist.empty_cta') }}</a>
                        <a href="{{ r('collections') }}" class="btn-secondary">{{ __('wishlist.empty_collections') }}</a>
                    </div>
                </div>
            </div>
        @else
            <div class="grid grid-cols-2 gap-x-4 gap-y-10 sm:gap-x-6 md:grid-cols-3 lg:grid-cols-4 lg:gap-y-14" data-reveal-stagger="70">
                @foreach ($products as $product)
                    <x-product-card :product="$product" data-reveal="up" />
                @endforeach
            </div>
            <div class="mt-14 text-center">
                <a href="{{ r('products.index') }}" class="link-arrow">
                    {{ __('cart.actions.continue') }}
                    <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12l-7.5 7.5M21 12H3"/></svg>
                </a>
            </div>
        @endif
    </section>
</x-app-layout>
