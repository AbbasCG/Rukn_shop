<x-app-layout :title="__('seo.cart_title')" :noindex="true">
    @php
        $returnDays = (int) config('shop.returns.days');
        $trust = [
            ['key' => 'shipping', 'icon' => 'M3 7h11v9H3zM14 10h4l3 3v3h-7M7.5 19a1.5 1.5 0 100-3 1.5 1.5 0 000 3zM17.5 19a1.5 1.5 0 100-3 1.5 1.5 0 000 3z'],
            ['key' => 'returns', 'icon' => 'M4 9h11a5 5 0 010 10H9M4 9l4-4M4 9l4 4'],
            ['key' => 'secure', 'icon' => 'M12 3l7 3v6c0 4.5-3 7.5-7 9-4-1.5-7-4.5-7-9V6l7-3zM9 12l2 2 4-4'],
            ['key' => 'support', 'icon' => 'M4 12a8 8 0 1116 0v4a2 2 0 01-2 2h-2v-6h4M4 12v4a2 2 0 002 2h2v-6H4'],
        ];
    @endphp

    @if($cartItems->isEmpty())
        {{-- Empty cart --}}
        <section class="relative overflow-hidden">
            <div class="pattern-star absolute inset-0 opacity-60" aria-hidden="true"></div>
            <div class="absolute inset-x-0 bottom-0 h-40 bg-gradient-to-t from-sand-50 to-transparent" aria-hidden="true"></div>
            <div class="container-x relative section-tight">
                <div class="mx-auto max-w-2xl text-center" data-reveal="up">
                    <div class="mx-auto mb-8 w-40 sm:w-48" aria-hidden="true">
                        <svg viewBox="0 0 200 220" fill="none" class="h-auto w-full">
                            <defs>
                                <linearGradient id="cart-empty-arch" x1="0" y1="0" x2="0" y2="1">
                                    <stop offset="0" stop-color="#E9DFCF" />
                                    <stop offset="1" stop-color="#F4EEE4" />
                                </linearGradient>
                            </defs>
                            <path d="M20 210V100C20 54 56 18 100 18s80 36 80 82v110z" fill="url(#cart-empty-arch)" />
                            <path d="M20 210V100C20 54 56 18 100 18s80 36 80 82v110" stroke="#CDA66B" stroke-width="1.5" />
                            <path d="M36 210V102c0-36 29-66 64-66s64 30 64 66v108" stroke="#CDA66B" stroke-opacity=".45" stroke-width="1" />
                            <path d="M100 58l7 17 17 7-17 7-7 17-7-17-17-7 17-7z" fill="#CDA66B" fill-opacity=".85" />
                            <path d="M68 132h64l-6 50H74z" fill="#FBF8F3" stroke="#1F1D20" stroke-width="2" stroke-linejoin="round" />
                            <path d="M84 132v-8a16 16 0 0132 0v8" stroke="#1F1D20" stroke-width="2" stroke-linecap="round" />
                            <circle cx="100" cy="156" r="4" fill="#D86945" />
                        </svg>
                    </div>
                    <p class="eyebrow justify-center">{{ __('cart.page.empty_eyebrow') }}</p>
                    <h1 class="display-md mt-4">{{ __('cart.empty.title') }}</h1>
                    <p class="lead mx-auto mt-4 max-w-lg">{{ __('cart.empty.subtitle') }} {{ __('cart.page.empty_hint') }}</p>
                    <div class="mt-10 flex flex-col items-center justify-center gap-3 sm:flex-row">
                        <a href="{{ r('products.index') }}" class="btn-accent btn-lg btn-shine w-full sm:w-auto" data-magnetic>
                            {{ __('cart.actions.continue') }}
                            <svg class="h-4 w-4 rtl:rotate-180" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M13 6l6 6-6 6" /></svg>
                        </a>
                        <a href="{{ r('collections') }}" class="btn-secondary btn-lg w-full sm:w-auto">{{ __('cart.page.browse_collections') }}</a>
                    </div>
                </div>

                <ul class="mx-auto mt-16 grid max-w-4xl grid-cols-2 gap-4 md:grid-cols-4" data-reveal-stagger="80">
                    @foreach($trust as $t)
                        <li class="glass rounded-3xl p-5 text-center" data-reveal="up">
                            <svg class="mx-auto h-6 w-6 text-oud-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $t['icon'] }}" /></svg>
                            <p class="mt-3 text-sm font-semibold text-primary-800">{{ __('ui.trust.' . $t['key'] . '_title') }}</p>
                            <p class="mt-1 text-xs text-primary-800/60">{{ __('ui.trust.' . $t['key'] . '_text', ['days' => $returnDays]) }}</p>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @else
        @php
            $itemCount = (int) $cartItems->sum(fn ($item) => (int) ($item->quantity ?? 1));
            $couponApplies = $totals->couponApplies();
            $threshold = \App\Support\Shipping::freeThreshold();
            $remainingForFree = $couponApplies ? 0 : \App\Support\Shipping::remainingForFree((float) $subtotal);
            $freeProgress = $threshold > 0 ? (int) min(100, round(((float) $subtotal / $threshold) * 100)) : 100;
        @endphp

        <section class="relative overflow-hidden">
            <div class="pattern-star absolute inset-x-0 top-0 h-64 opacity-50 [mask-image:linear-gradient(to_bottom,#000,transparent)]" aria-hidden="true"></div>

            <div class="container-x relative pb-20 pt-10 md:pb-28 md:pt-14">
                {{-- Header + steps --}}
                <div class="flex flex-col gap-6 md:flex-row md:items-end md:justify-between">
                    <div>
                        <p class="eyebrow">{{ __('cart.page.eyebrow') }}</p>
                        <h1 class="display-md mt-3">{{ __('cart.title') }}</h1>
                        <p class="mt-2 text-sm text-primary-800/60">{{ trans_choice('cart.page.items_count', $itemCount, ['count' => $itemCount]) }}</p>
                    </div>
                    <nav aria-label="{{ __('checkout.steps.label') }}">
                        <ol class="flex items-center gap-2 text-xs font-semibold sm:text-sm">
                            <li class="flex items-center gap-2 text-primary-800" aria-current="step">
                                <span class="flex h-7 w-7 items-center justify-center rounded-full bg-primary-800 text-[11px] text-white">1</span>
                                {{ __('checkout.steps.cart') }}
                            </li>
                            <li class="h-px w-6 bg-primary-800/20 sm:w-10" aria-hidden="true"></li>
                            <li class="flex items-center gap-2 text-primary-800/45">
                                <span class="flex h-7 w-7 items-center justify-center rounded-full border border-primary-800/20 text-[11px]">2</span>
                                {{ __('checkout.steps.details') }}
                            </li>
                            <li class="h-px w-6 bg-primary-800/20 sm:w-10" aria-hidden="true"></li>
                            <li class="flex items-center gap-2 text-primary-800/45">
                                <span class="flex h-7 w-7 items-center justify-center rounded-full border border-primary-800/20 text-[11px]">3</span>
                                {{ __('checkout.steps.payment') }}
                            </li>
                        </ol>
                    </nav>
                </div>

                <div class="mt-10 grid grid-cols-1 gap-8 lg:grid-cols-12 lg:gap-12">
                    {{-- Items --}}
                    <div class="lg:col-span-7 xl:col-span-8">
                        <ul class="space-y-4" data-reveal-stagger="70">
                            @foreach($cartItems as $item)
                                @php
                                    $product = $item->product;
                                    $imageUrl = $product->primaryImageUrl();
                                    // Current price (variant price if it has one); price_at_time only
                                    // records what it was when added.
                                    $price = $item->unitPrice();
                                    $regular = $item->regularUnitPrice();
                                    $stock = $item->availableStock();
                                    $variantLabel = $item->variant?->label();
                                    $valid = $item->isValid();
                                    $pricedAt = $item->price_at_time;
                                    $priceChanged = $pricedAt !== null && round((float) $pricedAt, 2) !== round((float) $price, 2);
                                    $qty = (int) ($item->quantity ?? 1);
                                    $itemTotal = $price * $qty;
                                    $productUrl = $product->is_active ? r('products.show', $product) : null;
                                @endphp
                                <li class="card p-4 sm:p-5 {{ $valid ? '' : 'ring-1 ring-red-200' }}" data-reveal="up">
                                    <article class="flex gap-4 sm:gap-6">
                                        <a @if($productUrl) href="{{ $productUrl }}" @endif class="group relative block shrink-0 overflow-hidden rounded-2xl bg-sand-100" tabindex="-1" aria-hidden="true">
                                            <img src="{{ $imageUrl }}" alt="" loading="lazy"
                                                 class="h-32 w-24 object-cover transition duration-700 ease-out-expo group-hover:scale-105 sm:h-40 sm:w-32 {{ $valid ? '' : 'opacity-50 grayscale' }}"
                                                 onerror="this.src='{{ asset(\App\Models\Product::FALLBACK_IMAGE) }}'">
                                        </a>

                                        <div class="flex min-w-0 flex-1 flex-col">
                                            <div class="flex items-start justify-between gap-3">
                                                <div class="min-w-0">
                                                    <h2 class="font-heading text-base leading-snug text-primary-800 sm:text-lg">
                                                        @if($productUrl)
                                                            <a href="{{ $productUrl }}" class="transition hover:text-accent-500"><bdi>{{ $product->name }}</bdi></a>
                                                        @else
                                                            <bdi>{{ $product->name }}</bdi>
                                                        @endif
                                                    </h2>
                                                    @if($variantLabel)
                                                        <p class="mt-1.5"><span class="chip"><bdi>{{ $variantLabel }}</bdi></span></p>
                                                    @endif
                                                </div>
                                                <p class="shrink-0 text-end text-base font-semibold text-primary-800 sm:text-lg">{{ money($itemTotal) }}</p>
                                            </div>

                                            <div class="mt-2 flex flex-wrap items-baseline gap-x-2 text-sm">
                                                <span class="sr-only">{{ __('cart.page.unit_price') }}:</span>
                                                <span class="{{ $regular > $price ? 'font-semibold text-accent-500' : 'text-primary-800/60' }}">{{ money($price) }}</span>
                                                @if($regular > $price)
                                                    <x-sale.was :amount="money($regular)" class="text-xs" />
                                                @endif
                                            </div>

                                            @unless($valid)
                                                <p class="mt-2 text-xs font-medium text-red-700">{{ __('cart.item.unavailable') }}</p>
                                            @endunless
                                            @if($priceChanged)
                                                <p class="mt-2 text-xs {{ $price > $pricedAt ? 'text-amber-700' : 'text-emerald-700' }}">{{ __('cart.item.price_changed', ['old' => money($pricedAt)]) }}</p>
                                            @endif
                                            @if($valid && $stock > 0 && $stock <= 3)
                                                <p class="mt-2 inline-flex items-center gap-1.5 text-xs font-medium text-accent-600">
                                                    <span class="h-1.5 w-1.5 rounded-full bg-accent-400" aria-hidden="true"></span>
                                                    {{ __('cart.page.only_left', ['count' => $stock]) }}
                                                </p>
                                            @endif

                                            <div class="mt-auto flex flex-wrap items-center justify-between gap-3 pt-4">
                                                {{-- Quantity --}}
                                                <div x-data="{ qty: {{ $qty }}, max: {{ max(1, (int) $stock) }}, busy: false,
                                                        go(v) { v = Math.max(1, Math.min(this.max, parseInt(v, 10) || 1)); this.qty = v; if (v === {{ $qty }}) return; this.busy = true; this.$nextTick(() => this.$refs.form.submit()); } }">
                                                    <form method="POST" action="{{ r('cart.update', ['line' => $item->lineKey()]) }}" x-ref="form">
                                                        @csrf
                                                        @method('PATCH')
                                                        <div class="inline-flex h-11 items-center rounded-full border border-primary-800/10 bg-sand-50 p-1" :class="busy && 'opacity-60'">
                                                            <button type="button" @click="go(qty - 1)" :disabled="busy || qty <= 1" @disabled($qty <= 1)
                                                                    class="flex h-9 w-9 items-center justify-center rounded-full text-primary-800 transition hover:bg-white focus-visible:bg-white disabled:cursor-not-allowed disabled:opacity-30"
                                                                    aria-label="{{ __('cart.page.decrease') }}">
                                                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" d="M5 12h14" /></svg>
                                                            </button>
                                                            <label for="qty-{{ $loop->index }}" class="sr-only">{{ __('cart.page.quantity') }}</label>
                                                            <input id="qty-{{ $loop->index }}" type="number" name="quantity" value="{{ $qty }}" min="1" max="{{ max(1, (int) $stock) }}" inputmode="numeric"
                                                                   x-model.number="qty" @change="go(qty)"
                                                                   class="h-9 w-10 border-0 bg-transparent p-0 text-center text-sm font-semibold text-primary-800 [appearance:textfield] focus:ring-0 [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none">
                                                            <button type="button" @click="go(qty + 1)" :disabled="busy || qty >= max" @disabled($qty >= $stock)
                                                                    class="flex h-9 w-9 items-center justify-center rounded-full text-primary-800 transition hover:bg-white focus-visible:bg-white disabled:cursor-not-allowed disabled:opacity-30"
                                                                    aria-label="{{ __('cart.page.increase') }}">
                                                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" d="M12 5v14M5 12h14" /></svg>
                                                            </button>
                                                        </div>
                                                    </form>
                                                </div>

                                                {{-- Remove --}}
                                                <form method="POST" action="{{ r('cart.destroy', ['line' => $item->lineKey()]) }}" x-data="{ removing: false }" @submit="removing = true">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" :disabled="removing" class="inline-flex h-10 items-center gap-2 rounded-full px-3 text-xs font-semibold text-primary-800/60 transition hover:bg-red-50 hover:text-red-700 disabled:opacity-60">
                                                        <svg x-show="!removing" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5-4h4m-4 0a1 1 0 00-1 1v1h6V4a1 1 0 00-1-1m-4 0h4M4 7h16" /></svg>
                                                        <svg x-show="removing" x-cloak class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path></svg>
                                                        {{ __('cart.item.remove') }}<span class="sr-only">: {{ $product->name }}</span>
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    </article>
                                </li>
                            @endforeach
                        </ul>

                        <div class="mt-6 flex flex-wrap items-center justify-between gap-4">
                            <a href="{{ r('products.index') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-primary-800 transition-colors hover:text-accent-500">
                                <svg class="h-4 w-4 rotate-180 rtl:rotate-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M13 6l6 6-6 6" /></svg>
                                {{ __('cart.actions.continue') }}
                            </a>
                            <form method="POST" action="{{ r('cart.clear') }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn-ghost btn-sm">{{ __('cart.actions.clear') }}</button>
                            </form>
                        </div>
                    </div>

                    {{-- Summary --}}
                    <aside class="lg:col-span-5 xl:col-span-4" aria-labelledby="cart-summary-title">
                        <div class="space-y-4 lg:sticky lg:top-28">
                            <div class="card relative overflow-hidden p-6 sm:p-8">
                                <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-oud-300 via-accent-400 to-oud-400" aria-hidden="true"></div>
                                <h2 id="cart-summary-title" class="font-heading text-xl text-primary-800">{{ __('cart.summary.title') }}</h2>

                                {{-- Free shipping progress --}}
                                @if(! $couponApplies && $threshold > 0)
                                    <div class="mt-5 rounded-2xl bg-sand-100 p-4">
                                        @if($remainingForFree > 0)
                                            <p class="text-sm text-primary-800">{{ __('cart.summary.free_shipping_hint', ['amount' => money($remainingForFree)]) }}</p>
                                        @else
                                            <p class="flex items-center gap-2 text-sm font-semibold text-emerald-800">
                                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
                                                {{ __('cart.page.free_shipping_reached') }}
                                            </p>
                                        @endif
                                        <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-white" role="progressbar" aria-label="{{ __('cart.page.free_shipping_progress') }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $freeProgress }}">
                                            <div class="h-full rounded-full bg-gradient-to-r from-oud-400 to-accent-400 transition-all duration-1000 ease-out-expo" style="width: {{ $freeProgress }}%"></div>
                                        </div>
                                    </div>
                                @endif

                                <dl class="mt-6 space-y-3 text-sm">
                                    <div class="flex items-center justify-between gap-4">
                                        <dt class="text-primary-800/70">{{ __('cart.summary.subtotal') }}</dt>
                                        <dd class="font-medium text-primary-800">{{ money($subtotal) }}</dd>
                                    </div>
                                    <div class="flex items-center justify-between gap-4">
                                        <dt class="text-primary-800/70">{{ __('cart.summary.shipping') }}</dt>
                                        <dd class="text-end font-medium {{ $couponApplies || $shipping <= 0 ? 'text-emerald-700' : 'text-primary-800' }}">
                                            {{ $couponApplies ? __('cart.coupon.shipping_with_code', ['code' => $totals->coupon->code]) : ($shipping > 0 ? money($shipping) : __('cart.summary.free')) }}
                                            @if($couponApplies && $totals->discount > 0)
                                                <span class="mt-0.5 block text-xs font-normal text-accent-600">{{ __('cart.page.you_save', ['amount' => money($totals->discount)]) }}</span>
                                            @endif
                                        </dd>
                                    </div>
                                    <div class="flex items-baseline justify-between gap-4 border-t border-primary-800/10 pt-4">
                                        <dt class="font-semibold text-primary-800">{{ __('shop.vat.total_incl') }}</dt>
                                        <dd class="font-heading text-2xl text-primary-800">{{ money($total) }}</dd>
                                    </div>
                                    <div class="flex items-center justify-between gap-4 text-xs text-primary-800/50">
                                        <dt>{{ __('shop.vat.included', ['rate' => \App\Support\Vat::rateLabel()]) }}</dt>
                                        <dd>{{ money(\App\Support\Vat::included((float) $total)) }}</dd>
                                    </div>
                                </dl>

                                {{-- Discount code --}}
                                <div class="mt-6 border-t border-primary-800/10 pt-5">
                                    @if ($totals->coupon)
                                        <div class="flex items-center justify-between gap-3 rounded-2xl border border-dashed {{ $couponApplies ? 'border-emerald-300 bg-emerald-50/60 text-emerald-900' : 'border-amber-300 bg-amber-50/60 text-amber-900' }} px-4 py-3 text-sm">
                                            <span class="flex items-center gap-2">
                                                @if ($couponApplies)
                                                    <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
                                                    <span>{{ __('cart.coupon.active_free_shipping', ['code' => $totals->coupon->code]) }}</span>
                                                @else
                                                    <span>{{ __('cart.coupon.below_minimum', ['code' => $totals->coupon->code, 'amount' => money($totals->coupon->min_order_amount)]) }}</span>
                                                @endif
                                            </span>
                                            <form method="POST" action="{{ r('cart.coupon.destroy') }}" class="shrink-0">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="text-xs font-semibold underline underline-offset-2 hover:no-underline">{{ __('cart.coupon.remove') }}</button>
                                            </form>
                                        </div>
                                    @else
                                        <form method="POST" action="{{ r('cart.coupon.store') }}">
                                            @csrf
                                            <label for="coupon-code" class="field-label">{{ __('cart.coupon.label') }}</label>
                                            <div class="flex gap-2">
                                                <input id="coupon-code" name="code" value="{{ old('code') }}" maxlength="40" autocomplete="off" dir="ltr"
                                                       placeholder="{{ __('cart.coupon.placeholder') }}"
                                                       @error('code', 'coupon') aria-invalid="true" aria-describedby="coupon-code-error" @enderror
                                                       class="field min-w-0 flex-1 py-2.5 uppercase placeholder:normal-case">
                                                <button type="submit" class="btn-secondary h-auto shrink-0 px-5">{{ __('cart.coupon.apply') }}</button>
                                            </div>
                                            @error('code', 'coupon')<p id="coupon-code-error" class="mt-2 text-xs text-red-700">{{ $message }}</p>@enderror
                                        </form>
                                    @endif
                                </div>

                                <div class="mt-6 space-y-3">
                                    @auth
                                        <a href="{{ r('checkout.index') }}" class="btn-accent btn-lg btn-shine w-full">
                                            {{ __('cart.actions.proceed') }}
                                            <svg class="h-4 w-4 rtl:rotate-180" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M13 6l6 6-6 6" /></svg>
                                        </a>
                                    @else
                                        <a href="{{ r('checkout.index') }}" class="btn-accent btn-lg btn-shine w-full">
                                            {{ __('cart.actions.checkout_guest') }}
                                            <svg class="h-4 w-4 rtl:rotate-180" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M13 6l6 6-6 6" /></svg>
                                        </a>
                                        <a href="{{ r('login') }}" class="btn-ghost w-full">{{ __('cart.actions.login_checkout') }}</a>
                                    @endauth
                                    <p class="flex items-center justify-center gap-2 text-center text-xs text-primary-800/55">
                                        <svg class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M7 11V8a5 5 0 0110 0v3M6 11h12v9H6z" /></svg>
                                        {{ __('cart.page.checkout_note') }}
                                    </p>
                                </div>
                            </div>

                            {{-- Trust --}}
                            <ul class="grid grid-cols-2 gap-3">
                                @foreach($trust as $t)
                                    <li class="flex items-start gap-3 rounded-2xl border border-primary-800/5 bg-white/60 p-3.5">
                                        <svg class="mt-0.5 h-5 w-5 shrink-0 text-oud-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $t['icon'] }}" /></svg>
                                        <span>
                                            <span class="block text-xs font-semibold text-primary-800">{{ __('ui.trust.' . $t['key'] . '_title') }}</span>
                                            <span class="mt-0.5 block text-[11px] leading-snug text-primary-800/55">{{ __('ui.trust.' . $t['key'] . '_text', ['days' => $returnDays]) }}</span>
                                        </span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </aside>
                </div>
            </div>
        </section>
    @endif
</x-app-layout>
