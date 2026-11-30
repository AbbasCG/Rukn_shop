@props(['product'])

@php
    $stock = (int) ($product->stock ?? 0);
    $soldOut = $stock <= 0;
    $lowStock = ! $soldOut && $stock <= 5;
    $url = r('products.show', $product);
    // Sold in sizes/colours: the choice is made on the product page.
    $hasVariants = $product->hasVariants();
    [$minPrice, $maxPrice] = $product->priceRange();
    [$regularMin, $regularMax] = $product->regularPriceRange();
    // Crossed-out regular price while a reduction runs.
    $wasText = $minPrice < $regularMin
        ? ($regularMin < $regularMax ? __('product.price_from', ['price' => money($regularMin)]) : money($regularMin))
        : null;
    $priceText = $minPrice < $maxPrice ? __('product.price_from', ['price' => money($minPrice)]) : money($minPrice);
    // A second real photo is shown on hover (desktop).
    $photos = $product->imageUrls();
    $hoverImage = ! $soldOut && count($photos) > 1 ? $photos[1] : null;
    // "New" only for recently added pieces that carry no other badge.
    $isNew = ! $soldOut && ! $wasText && $product->created_at && $product->created_at->gt(now()->subDays(30));
    $fallback = asset(\App\Models\Product::FALLBACK_IMAGE);
@endphp

{{-- One product card for the whole storefront (home, shop, favourites, related products). --}}
<article {{ $attributes->merge(['class' => 'group relative flex flex-col']) }}>
    <div class="relative">
        <a href="{{ $url }}" class="relative block aspect-[4/5] overflow-hidden rounded-3xl bg-sand-100 ring-1 ring-primary-800/5" tabindex="-1" aria-hidden="true">
            <img
                src="{{ $product->primaryImageUrl() }}"
                alt=""
                loading="lazy"
                decoding="async"
                class="h-full w-full object-cover transition duration-[1200ms] ease-out-expo group-hover:scale-[1.06] {{ $hoverImage ? 'lg:group-hover:opacity-0' : '' }} {{ $soldOut ? 'opacity-60 grayscale' : '' }}"
                onerror="this.onerror=null;this.src='{{ $fallback }}'"
            >
            @if($hoverImage)
                <img
                    src="{{ $hoverImage }}"
                    alt=""
                    loading="lazy"
                    decoding="async"
                    class="absolute inset-0 hidden h-full w-full scale-[1.04] object-cover opacity-0 transition duration-[1200ms] ease-out-expo group-hover:scale-100 group-hover:opacity-100 lg:block"
                    onerror="this.remove()"
                >
            @endif
            {{-- Soft shade so the floating buttons stay readable on light photos --}}
            <span class="pointer-events-none absolute inset-x-0 bottom-0 h-1/3 bg-gradient-to-t from-primary-900/25 to-transparent opacity-0 transition-opacity duration-500 group-hover:opacity-100" aria-hidden="true"></span>
        </a>

        {{-- Badges --}}
        <div class="pointer-events-none absolute start-3 top-3 flex flex-col items-start gap-1.5">
            @if($soldOut)
                <span class="rounded-full bg-white/95 px-3 py-1 text-[11px] font-semibold text-primary-800 shadow-soft backdrop-blur">{{ __('shop.out_of_stock') }}</span>
            @endif
            <x-sale.badge :product="$product" />
            @if($isNew)
                <span class="rounded-full bg-primary-800/90 px-3 py-1 text-[11px] font-semibold text-sand-50 backdrop-blur">{{ __('shop.card.new') }}</span>
            @endif
            @if($lowStock)
                <span class="rounded-full bg-oud-300/95 px-3 py-1 text-[11px] font-semibold text-primary-800 backdrop-blur">{{ __('shop.low_stock', ['count' => $stock]) }}</span>
            @endif
        </div>

        <x-wishlist-button :product="$product" size="sm" class="absolute end-3 top-3" />

        {{-- Quick action: a round button on touch screens, a pill that slides up on hover (desktop). --}}
        @php
            $quickClass = 'absolute bottom-3 end-3 inline-flex h-10 w-10 items-center justify-center gap-2 rounded-full bg-white/95 text-sm font-semibold text-primary-800 shadow-soft backdrop-blur transition duration-500 ease-out-expo hover:bg-primary-800 hover:text-sand-50 focus-visible:translate-y-0 focus-visible:opacity-100 disabled:cursor-not-allowed disabled:opacity-60 lg:inset-x-3 lg:w-auto lg:translate-y-3 lg:opacity-0 lg:group-hover:translate-y-0 lg:group-hover:opacity-100';
        @endphp
        @if($soldOut)
            <a href="{{ $url }}" class="{{ $quickClass }}" aria-label="{{ __('shop.view_product') }}: {{ $product->name }}">
                <svg class="h-5 w-5 lg:hidden rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12l-7.5 7.5M21 12H3"/></svg>
                <span class="hidden lg:inline">{{ __('shop.view_product') }}</span>
            </a>
        @elseif($hasVariants)
            <a href="{{ $url }}" class="{{ $quickClass }}" aria-label="{{ __('product.choose_options') }}: {{ $product->name }}">
                <svg class="h-5 w-5 lg:hidden rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12l-7.5 7.5M21 12H3"/></svg>
                <span class="hidden lg:inline">{{ __('product.choose_options') }}</span>
            </a>
        @else
            <button
                type="button"
                x-data="addToCart({
                    url: @js(r('cart.store')),
                    productId: {{ (int) $product->id }},
                    addedMessage: @js(__('shop.added')),
                    errorMessage: @js(__('shop.add_failed')),
                })"
                @click.prevent="add()"
                :disabled="loading"
                :aria-busy="loading.toString()"
                aria-label="{{ __('shop.add_to_cart') }}: {{ $product->name }}"
                class="{{ $quickClass }}"
            >
                <svg x-show="!added" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5V6a3.75 3.75 0 1 0-7.5 0v4.5m11.356-1.993 1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 0 1-1.12-1.243l1.264-12A1.125 1.125 0 0 1 5.513 7.5h12.974c.576 0 1.059.435 1.119 1.007Z"/></svg>
                <svg x-show="added" x-cloak class="h-5 w-5 text-accent-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
                <span class="hidden lg:inline" x-show="!added">{{ __('shop.add_to_cart') }}</span>
                <span class="hidden lg:inline" x-show="added" x-cloak>{{ __('shop.added') }}</span>
            </button>
        @endif
    </div>

    <div class="flex flex-1 flex-col gap-1 px-1 pt-4">
        @if($product->category)
            <span class="text-[11px] font-semibold uppercase tracking-[0.18em] text-oud-600 rtl:tracking-normal rtl:text-xs">{{ $product->category->display_name }}</span>
        @endif

        <h3 class="font-sans text-[15px] font-medium leading-snug text-primary-800 line-clamp-2">
            <a href="{{ $url }}" class="bg-[length:0_1px] bg-left-bottom bg-no-repeat transition-[background-size] duration-500 [background-image:linear-gradient(currentColor,currentColor)] hover:bg-[length:100%_1px] focus-visible:bg-[length:100%_1px] rtl:bg-right-bottom"><bdi>{{ $product->name }}</bdi></a>
        </h3>

        <p class="mt-auto flex flex-wrap items-baseline gap-x-2 pt-1">
            <span class="text-base font-semibold {{ $wasText ? 'text-accent-600' : 'text-primary-800' }}">{{ $priceText }}</span>
            @if($wasText)
                <x-sale.was :amount="$wasText" class="text-sm" />
            @endif
        </p>
    </div>
</article>
