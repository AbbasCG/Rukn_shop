@props(['product', 'size' => 'md'])
{{-- Heart: add to / remove from favourites (works for guests too). --}}
@php
    $saved = \App\Support\Wishlist::has($product->id);
    $box = $size === 'sm' ? 'h-9 w-9' : 'h-12 w-12';
    $icon = $size === 'sm' ? 'h-[18px] w-[18px]' : 'h-6 w-6';
@endphp
<button type="button"
    x-data="wishlistButton({ url: @js(r('wishlist.toggle', $product)), saved: @js($saved), errorMessage: @js(__('shop.add_failed')) })"
    @click.prevent="toggle()" @wishlist-changed.window="sync($event)"
    :aria-pressed="saved.toString()" aria-pressed="{{ $saved ? 'true' : 'false' }}"
    :title="saved ? @js(__('wishlist.remove')) : @js(__('wishlist.add'))" title="{{ $saved ? __('wishlist.remove') : __('wishlist.add') }}"
    :aria-label="saved ? @js(__('wishlist.remove')) : @js(__('wishlist.add'))" aria-label="{{ $saved ? __('wishlist.remove') : __('wishlist.add') }}"
    {{ $attributes->merge(['class' => "group/heart inline-flex {$box} items-center justify-center rounded-full bg-white/90 text-primary-800 shadow-soft ring-1 ring-primary-800/5 backdrop-blur transition duration-300 ease-out-expo hover:scale-110 hover:text-accent-500 active:scale-95"]) }}>
    <svg fill="none" class="{{ $icon }} transition-transform duration-300 ease-out-expo" :class="saved ? 'fill-accent-400 text-accent-400 scale-110' : 'fill-transparent'" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12z" />
    </svg>
</button>
