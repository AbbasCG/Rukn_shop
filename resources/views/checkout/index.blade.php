<x-app-layout :title="__('seo.checkout_title')" :noindex="true">
    @php
        $user = auth()->user();
        $returnDays = (int) config('shop.returns.days');
        $paymentMethods = \App\Support\Payments::methods();
        $couponApplies = $totals->couponApplies();
        $shippingText = $couponApplies
            ? __('cart.coupon.shipping_with_code', ['code' => $totals->coupon->code])
            : ($shipping > 0 ? money($shipping) : __('cart.summary.free'));
        $itemCount = (int) $cartItems->sum(fn ($item) => (int) ($item->quantity ?? 1));

        $fieldClass = fn (string $name) => 'field' . ($errors->has($name) ? ' border-red-300 focus:border-red-400 focus:ring-red-200/50' : '');
    @endphp

    <section class="relative overflow-hidden">
        <div class="pattern-star absolute inset-x-0 top-0 h-64 opacity-50 [mask-image:linear-gradient(to_bottom,#000,transparent)]" aria-hidden="true"></div>

        <div class="container-x relative pb-20 pt-10 md:pb-28 md:pt-14">
            {{-- Header + steps --}}
            <div class="flex flex-col gap-6 md:flex-row md:items-end md:justify-between">
                <div>
                    <p class="eyebrow">{{ __('checkout.steps.details') }}</p>
                    <h1 class="display-md mt-3">{{ __('checkout.title') }}</h1>
                    <p class="mt-2 text-sm text-primary-800/60">{{ __('checkout.subtitle') }}</p>
                </div>
                <nav aria-label="{{ __('checkout.steps.label') }}">
                    <ol class="flex items-center gap-2 text-xs font-semibold sm:text-sm">
                        <li>
                            <a href="{{ r('cart.index') }}" class="flex items-center gap-2 text-primary-800/70 transition hover:text-primary-800">
                                <span class="flex h-7 w-7 items-center justify-center rounded-full bg-oud-300/60 text-primary-800">
                                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
                                </span>
                                {{ __('checkout.steps.cart') }}<span class="sr-only"> ({{ __('checkout.steps.done') }})</span>
                            </a>
                        </li>
                        <li class="h-px w-6 bg-oud-400 sm:w-10" aria-hidden="true"></li>
                        <li class="flex items-center gap-2 text-primary-800" aria-current="step">
                            <span class="flex h-7 w-7 items-center justify-center rounded-full bg-primary-800 text-[11px] text-white ring-4 ring-primary-800/10">2</span>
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
                {{-- Form --}}
                <form method="POST" action="{{ r('checkout.store') }}" class="space-y-6 lg:col-span-7 xl:col-span-8"
                      x-data="{ sending: false }" @submit="sending = true">
                    @csrf

                    {{-- 1. Contact --}}
                    <fieldset class="card p-6 sm:p-8">
                        <legend class="flex items-center gap-3">
                            <span class="flex h-8 w-8 items-center justify-center rounded-full bg-sand-100 font-heading text-sm text-primary-800" aria-hidden="true">1</span>
                            <span class="font-heading text-lg text-primary-800">{{ __('checkout.sections.contact') }}</span>
                        </legend>
                        <div class="mt-2 flex flex-wrap items-center justify-between gap-x-4 gap-y-2">
                            <p class="text-sm text-primary-800/55">{{ __('checkout.sections.contact_hint') }}</p>
                            @guest
                                <a href="{{ r('login') }}" class="text-sm font-semibold text-accent-500 underline-offset-4 hover:underline">{{ __('checkout.have_account') }}</a>
                            @endguest
                        </div>

                        <div class="mt-6 grid grid-cols-1 gap-5 md:grid-cols-2">
                            <div class="md:col-span-2">
                                <label for="checkout-name" class="field-label">{{ __('checkout.form.name') }}</label>
                                <input id="checkout-name" autocomplete="name" @error('name') aria-invalid="true" aria-describedby="checkout-name-error" @enderror name="name" value="{{ old('name', $user->name ?? '') }}" class="{{ $fieldClass('name') }}" required />
                                @error('name')<p id="checkout-name-error" class="mt-1.5 text-xs text-red-700">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="checkout-email" class="field-label">{{ __('checkout.form.email') }}</label>
                                <input id="checkout-email" autocomplete="email" @error('email') aria-invalid="true" aria-describedby="checkout-email-error" @enderror type="email" name="email" value="{{ old('email', $user->email ?? '') }}" class="{{ $fieldClass('email') }}" dir="ltr" required />
                                @error('email')<p id="checkout-email-error" class="mt-1.5 text-xs text-red-700">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="checkout-phone" class="field-label">{{ __('checkout.form.phone') }}</label>
                                <input id="checkout-phone" autocomplete="tel" type="tel" inputmode="tel" @error('phone') aria-invalid="true" aria-describedby="checkout-phone-error" @enderror name="phone" value="{{ old('phone', $user->phone ?? '') }}" class="{{ $fieldClass('phone') }}" dir="ltr" required />
                                @error('phone')<p id="checkout-phone-error" class="mt-1.5 text-xs text-red-700">{{ $message }}</p>@enderror
                            </div>
                        </div>
                    </fieldset>

                    {{-- 2. Address --}}
                    <fieldset class="card p-6 sm:p-8">
                        <legend class="flex items-center gap-3">
                                <span class="flex h-8 w-8 items-center justify-center rounded-full bg-sand-100 font-heading text-sm text-primary-800" aria-hidden="true">2</span>
                                <span class="font-heading text-lg text-primary-800">{{ __('checkout.sections.address') }}</span>
                            </legend>
                        <p class="mt-2 text-sm text-primary-800/55">{{ __('checkout.sections.address_hint') }}</p>

                        <div class="mt-6 grid grid-cols-1 gap-5 md:grid-cols-6">
                            <div class="md:col-span-6">
                                <label for="checkout-address_line1" class="field-label">{{ __('checkout.form.address1') }}</label>
                                <input id="checkout-address_line1" autocomplete="address-line1" @error('address_line1') aria-invalid="true" aria-describedby="checkout-address_line1-error" @enderror name="address_line1" value="{{ old('address_line1', $user->address_line1 ?? $user->address ?? '') }}" class="{{ $fieldClass('address_line1') }}" required />
                                @error('address_line1')<p id="checkout-address_line1-error" class="mt-1.5 text-xs text-red-700">{{ $message }}</p>@enderror
                            </div>
                            <div class="md:col-span-6">
                                <label for="checkout-address_line2" class="field-label">{{ __('checkout.form.address2') }} <span class="font-normal text-primary-800/45">({{ __('checkout.optional') }})</span></label>
                                <input id="checkout-address_line2" autocomplete="address-line2" @error('address_line2') aria-invalid="true" aria-describedby="checkout-address_line2-error" @enderror name="address_line2" value="{{ old('address_line2', $user->address_line2 ?? '') }}" class="{{ $fieldClass('address_line2') }}" />
                                @error('address_line2')<p id="checkout-address_line2-error" class="mt-1.5 text-xs text-red-700">{{ $message }}</p>@enderror
                            </div>
                            <div class="md:col-span-2">
                                <label for="checkout-postal_code" class="field-label">{{ __('checkout.form.postal_code') }}</label>
                                <input id="checkout-postal_code" autocomplete="postal-code" @error('postal_code') aria-invalid="true" aria-describedby="checkout-postal_code-error" @enderror name="postal_code" value="{{ old('postal_code', $user->postal_code ?? '') }}" class="{{ $fieldClass('postal_code') }}" required />
                                @error('postal_code')<p id="checkout-postal_code-error" class="mt-1.5 text-xs text-red-700">{{ $message }}</p>@enderror
                            </div>
                            <div class="md:col-span-2">
                                <label for="checkout-city" class="field-label">{{ __('checkout.form.city') }}</label>
                                <input id="checkout-city" autocomplete="address-level2" @error('city') aria-invalid="true" aria-describedby="checkout-city-error" @enderror name="city" value="{{ old('city', $user->city ?? '') }}" class="{{ $fieldClass('city') }}" required />
                                @error('city')<p id="checkout-city-error" class="mt-1.5 text-xs text-red-700">{{ $message }}</p>@enderror
                            </div>
                            <div class="md:col-span-2">
                                <label for="checkout-country" class="field-label">{{ __('checkout.form.country') }}</label>
                                <input id="checkout-country" autocomplete="country-name" @error('country') aria-invalid="true" aria-describedby="checkout-country-error" @enderror name="country" value="{{ old('country', $user->country ?? '') }}" class="{{ $fieldClass('country') }}" required />
                                @error('country')<p id="checkout-country-error" class="mt-1.5 text-xs text-red-700">{{ $message }}</p>@enderror
                            </div>
                        </div>
                    </fieldset>

                    {{-- 3. Shipping + payment --}}
                    <div class="card p-6 sm:p-8">
                        <fieldset>
                            <legend class="flex items-center gap-3">
                                    <span class="flex h-8 w-8 items-center justify-center rounded-full bg-sand-100 font-heading text-sm text-primary-800" aria-hidden="true">3</span>
                                    <span class="font-heading text-lg text-primary-800">{{ __('checkout.sections.shipping') }}</span>
                                </legend>
                            <span class="sr-only">{{ __('checkout.form.shipping_method') }}</span>
                            <label class="mt-5 flex cursor-pointer items-center gap-4 rounded-2xl border border-primary-800/10 bg-sand-50 p-4 transition has-[:checked]:border-primary-800 has-[:checked]:bg-white has-[:checked]:shadow-soft has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-accent-400/60">
                                <input type="radio" id="checkout-shipping_method" name="shipping_method" value="flat" checked required
                                       @error('shipping_method') aria-invalid="true" aria-describedby="checkout-shipping_method-error" @enderror
                                       class="h-4 w-4 border-primary-800/30 text-primary-800 focus:ring-accent-400">
                                <svg class="h-6 w-6 shrink-0 text-oud-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 7h11v9H3zM14 10h4l3 3v3h-7M7.5 19a1.5 1.5 0 100-3 1.5 1.5 0 000 3zM17.5 19a1.5 1.5 0 100-3 1.5 1.5 0 000 3z" /></svg>
                                <span class="min-w-0 flex-1">
                                    <span class="block text-sm font-semibold text-primary-800">{{ __('checkout.form.shipping_options.flat') }}</span>
                                    <span class="block text-xs text-primary-800/55">{{ __('checkout.shipping_estimate', ['min' => (int) config('shop.shipping.delivery_days_min'), 'max' => (int) config('shop.shipping.delivery_days_max')]) }}</span>
                                </span>
                                <span class="shrink-0 text-sm font-semibold {{ $couponApplies || $shipping <= 0 ? 'text-emerald-700' : 'text-primary-800' }}">{{ $shippingText }}</span>
                            </label>
                            @error('shipping_method')<p id="checkout-shipping_method-error" class="mt-1.5 text-xs text-red-700">{{ $message }}</p>@enderror
                        </fieldset>

                        <fieldset class="mt-8 border-t border-primary-800/10 pt-8">
                            <legend class="flex items-center gap-3">
                                    <span class="flex h-8 w-8 items-center justify-center rounded-full bg-sand-100 font-heading text-sm text-primary-800" aria-hidden="true">4</span>
                                    <span class="font-heading text-lg text-primary-800">{{ __('checkout.form.payment_method') }}</span>
                                </legend>
                            <p class="mt-2 text-sm text-primary-800/55">{{ __('checkout.sections.payment_hint') }}</p>
                            <div class="mt-5 grid gap-3 {{ count($paymentMethods) > 1 ? 'sm:grid-cols-2' : '' }}">
                                @foreach($paymentMethods as $method)
                                    @php $online = $method === 'mollie'; @endphp
                                    <label class="relative flex cursor-pointer items-start gap-4 rounded-2xl border border-primary-800/10 bg-sand-50 p-4 transition hover:border-primary-800/30 has-[:checked]:border-primary-800 has-[:checked]:bg-white has-[:checked]:shadow-soft has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-accent-400/60">
                                        <input type="radio" name="payment_method" value="{{ $method }}" class="mt-1 h-4 w-4 border-primary-800/30 text-primary-800 focus:ring-accent-400" required
                                               @error('payment_method') aria-invalid="true" aria-describedby="checkout-payment_method-error" @enderror
                                               @checked(old('payment_method', $paymentMethods[0]) === $method)>
                                        <span class="min-w-0 flex-1">
                                            <span class="flex items-center justify-between gap-2">
                                                <span class="text-sm font-semibold text-primary-800">{{ __('checkout.payment.' . ($online ? 'online' : 'cod')) }}</span>
                                                @if($online)
                                                    <svg class="h-5 w-5 shrink-0 text-oud-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 7a2 2 0 012-2h14a2 2 0 012 2v10a2 2 0 01-2 2H5a2 2 0 01-2-2zM3 10h18M7 15h3" /></svg>
                                                @else
                                                    <svg class="h-5 w-5 shrink-0 text-oud-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10l9-6 9 6v9a1 1 0 01-1 1h-5v-6H9v6H4a1 1 0 01-1-1z" /></svg>
                                                @endif
                                            </span>
                                            <span class="mt-1 block text-xs leading-relaxed text-primary-800/60">{{ __('checkout.payment.' . ($online ? 'online_desc' : 'cod_desc')) }}</span>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                            @error('payment_method')<p id="checkout-payment_method-error" class="mt-1.5 text-xs text-red-700">{{ $message }}</p>@enderror
                        </fieldset>
                    </div>

                    {{-- Place order --}}
                    <div class="card p-6 sm:p-8">
                        <p class="text-xs leading-relaxed text-primary-800/60 [&_a]:font-medium [&_a]:text-primary-800">{!! __('legal.checkout_notice', [
                            'terms' => '<a href="' . e(r('terms-of-service')) . '" class="underline underline-offset-2" target="_blank">' . e(__('legal.withdrawal.terms_link')) . '</a>',
                            'days' => $returnDays,
                            'form' => '<a href="' . e(r('withdrawal-form')) . '" class="underline underline-offset-2" target="_blank">' . e(__('footer.links.withdrawal')) . '</a>',
                        ]) !!}</p>
                        <div class="mt-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                            <p class="flex items-center gap-2 text-xs text-primary-800/55">
                                <svg class="h-4 w-4 shrink-0 text-emerald-700" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M7 11V8a5 5 0 0110 0v3M6 11h12v9H6z" /></svg>
                                {{ __('checkout.secure_note') }}
                            </p>
                            <button type="submit" class="btn-accent btn-lg btn-shine w-full shrink-0 sm:w-auto" :disabled="sending">
                                <svg x-show="sending" x-cloak class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path></svg>
                                {{ __('checkout.form.submit') }} · {{ money($total) }}
                            </button>
                        </div>
                    </div>
                </form>

                {{-- Summary --}}
                <aside class="lg:col-span-5 xl:col-span-4" aria-labelledby="checkout-summary-title">
                    <div class="space-y-4 lg:sticky lg:top-28">
                        <div class="card relative overflow-hidden p-6 sm:p-8">
                            <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-oud-300 via-accent-400 to-oud-400" aria-hidden="true"></div>
                            <div class="flex items-baseline justify-between gap-3">
                                <h2 id="checkout-summary-title" class="font-heading text-xl text-primary-800">{{ __('checkout.summary.title') }}</h2>
                                <span class="text-xs text-primary-800/55">{{ trans_choice('cart.page.items_count', $itemCount, ['count' => $itemCount]) }}</span>
                            </div>

                            <ul class="mt-6 max-h-[22rem] space-y-4 overflow-y-auto pe-1">
                                @foreach($cartItems as $item)
                                    @php
                                        $qty = (int) ($item->quantity ?? 1);
                                        $price = $item->unitPrice();
                                        $variantLabel = $item->variant?->label();
                                    @endphp
                                    <li class="flex items-center gap-4">
                                        <div class="relative shrink-0">
                                            <img src="{{ $item->product->primaryImageUrl() }}" alt="" loading="lazy"
                                                 class="h-20 w-16 rounded-xl bg-sand-100 object-cover"
                                                 onerror="this.src='{{ asset(\App\Models\Product::FALLBACK_IMAGE) }}'">
                                            <span class="absolute -end-2 -top-2 flex h-6 min-w-6 items-center justify-center rounded-full bg-primary-800 px-1.5 text-[11px] font-semibold text-white ring-2 ring-white">{{ $qty }}</span>
                                        </div>
                                        <div class="min-w-0 flex-1 text-sm">
                                            <p class="font-medium leading-snug text-primary-800"><bdi>{{ $item->product->name }}</bdi> <span class="sr-only">× {{ $qty }}</span></p>
                                            @if($variantLabel)<p class="mt-0.5 text-xs text-primary-800/55"><bdi>{{ $variantLabel }}</bdi></p>@endif
                                        </div>
                                        <div class="text-end text-sm font-semibold text-primary-800">
                                            {{ money($price * $qty) }}
                                            @if($item->regularUnitPrice() > $price)
                                                <x-sale.was :amount="money($item->regularUnitPrice() * $qty)" class="block text-xs" />
                                            @endif
                                        </div>
                                    </li>
                                @endforeach
                            </ul>

                            <dl class="mt-6 space-y-3 border-t border-primary-800/10 pt-5 text-sm">
                                <div class="flex items-center justify-between gap-4">
                                    <dt class="text-primary-800/70">{{ __('checkout.summary.subtotal') }}</dt>
                                    <dd class="font-medium text-primary-800">{{ money($subtotal) }}</dd>
                                </div>
                                <div class="flex items-center justify-between gap-4">
                                    <dt class="text-primary-800/70">{{ __('checkout.summary.shipping') }}</dt>
                                    <dd class="text-end font-medium {{ $couponApplies || $shipping <= 0 ? 'text-emerald-700' : 'text-primary-800' }}">{{ $shippingText }}</dd>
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

                            <a href="{{ r('cart.index') }}" class="mt-6 inline-flex items-center gap-2 text-sm font-semibold text-primary-800 transition-colors hover:text-accent-500">
                                <svg class="h-4 w-4 rotate-180 rtl:rotate-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M13 6l6 6-6 6" /></svg>
                                {{ __('checkout.summary.back_to_cart') }}
                            </a>
                        </div>

                        {{-- Reassurance --}}
                        <div class="rounded-3xl bg-primary-800 p-6 text-white">
                            <p class="font-heading text-base">{{ __('checkout.reassurance_title') }}</p>
                            <ul class="mt-4 space-y-3 text-sm">
                                @foreach(['secure' => 'M12 3l7 3v6c0 4.5-3 7.5-7 9-4-1.5-7-4.5-7-9V6l7-3zM9 12l2 2 4-4', 'returns' => 'M4 9h11a5 5 0 010 10H9M4 9l4-4M4 9l4 4', 'support' => 'M4 12a8 8 0 1116 0v4a2 2 0 01-2 2h-2v-6h4M4 12v4a2 2 0 002 2h2v-6H4'] as $key => $icon)
                                    <li class="flex items-start gap-3">
                                        <svg class="mt-0.5 h-5 w-5 shrink-0 text-oud-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}" /></svg>
                                        <span>
                                            <span class="block font-semibold">{{ __('ui.trust.' . $key . '_title') }}</span>
                                            <span class="block text-xs text-white/65">{{ __('ui.trust.' . $key . '_text', ['days' => $returnDays]) }}</span>
                                        </span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                </aside>
            </div>
        </div>
    </section>
</x-app-layout>
