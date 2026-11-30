<x-app-layout :title="__('seo.order_title', ['number' => $order->number])" :noindex="true">
    @php
        $paymentLabel = match ($order->payment_method) {
            'mollie' => __('checkout.payment.online'),
            'cod' => __('checkout.payment.cod'),
            null, '' => '-',
            default => ucfirst(str_replace('_', ' ', $order->payment_method)),
        };
        $nextSteps = [
            ['text' => __('orders.thanks.next_email', ['email' => $order->email]), 'icon' => 'M4 6h16v12H4zM4 7l8 6 8-6'],
            ['text' => __('orders.thanks.next_prepare'), 'icon' => 'M4 8l8-4 8 4v8l-8 4-8-4zM4 8l8 4 8-4M12 12v8'],
            ['text' => __('orders.thanks.next_ship'), 'icon' => 'M3 7h11v9H3zM14 10h4l3 3v3h-7M7.5 19a1.5 1.5 0 100-3 1.5 1.5 0 000 3zM17.5 19a1.5 1.5 0 100-3 1.5 1.5 0 000 3z'],
        ];
    @endphp

    <style>
        @media (prefers-reduced-motion: no-preference) {
            .rk-check-ring { stroke-dasharray: 190; stroke-dashoffset: 190; animation: rk-draw 900ms cubic-bezier(.16, 1, .3, 1) 150ms forwards; }
            .rk-check-mark { stroke-dasharray: 48; stroke-dashoffset: 48; animation: rk-draw 600ms cubic-bezier(.16, 1, .3, 1) 850ms forwards; }
            .rk-check-pop { animation: rk-pop 700ms cubic-bezier(.16, 1, .3, 1) both; }
            @keyframes rk-draw { to { stroke-dashoffset: 0; } }
            @keyframes rk-pop { from { opacity: 0; transform: scale(.85); } to { opacity: 1; transform: scale(1); } }
        }
    </style>

    {{-- Thank you --}}
    <section class="relative overflow-hidden bg-sand-100">
        <div class="absolute inset-0 bg-[radial-gradient(ellipse_at_top,rgba(205,166,107,0.25),transparent_60%)]" aria-hidden="true"></div>
        <div class="pattern-star absolute inset-0 opacity-40" aria-hidden="true"></div>
        <div data-3d-scene="stars" class="pointer-events-none absolute inset-0" aria-hidden="true"></div>
        <div class="grain" aria-hidden="true"></div>

        <div class="container-x relative py-16 text-center md:py-24">
            <div class="rk-check-pop mx-auto flex h-24 w-24 items-center justify-center rounded-full bg-white shadow-lift">
                <svg class="h-16 w-16" viewBox="0 0 64 64" fill="none" aria-hidden="true">
                    <circle class="rk-check-ring" cx="32" cy="32" r="30" stroke="#CDA66B" stroke-width="2.5" stroke-linecap="round" transform="rotate(-90 32 32)" />
                    <path class="rk-check-mark" d="M20 33l8 8 16-17" stroke="#1F1D20" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
            </div>
            <p class="eyebrow mt-8 justify-center">{{ __('orders.thanks.eyebrow') }}</p>
            <h1 class="display-md mx-auto mt-4 max-w-2xl" data-split>{{ __('orders.confirmation.thank_you') }}</h1>
            <p class="lead mx-auto mt-4 max-w-xl">{{ __('orders.confirmation.received') }}</p>
            <p class="mt-6 inline-flex flex-wrap items-center justify-center gap-2 rounded-full bg-white/80 px-5 py-2 text-sm text-primary-800/80 shadow-soft backdrop-blur">
                {!! __('checkout.confirmation.placed_with_number', ['number' => '<span class="font-semibold text-primary-800" dir="ltr">#' . e($order->number) . '</span>']) !!}
            </p>
        </div>
    </section>

    <section class="container-x pb-20 pt-10 md:pb-28 md:pt-14">
        <div class="grid grid-cols-1 gap-8 lg:grid-cols-12 lg:gap-12">
            {{-- Next steps --}}
            <div class="space-y-6 lg:col-span-5" data-reveal="up">
                <div class="card p-6 sm:p-8">
                    <h2 class="font-heading text-xl text-primary-800">{{ __('orders.thanks.next_title') }}</h2>
                    <ol class="mt-6 space-y-5">
                        @foreach($nextSteps as $step)
                            <li class="relative flex gap-4">
                                @unless($loop->last)
                                    <span class="absolute start-5 top-11 h-[calc(100%-1.25rem)] w-px bg-oud-300" aria-hidden="true"></span>
                                @endunless
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-sand-100 text-oud-600">
                                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $step['icon'] }}" /></svg>
                                </span>
                                <p class="pt-2 text-sm leading-relaxed text-primary-800/80"><bdi>{{ $step['text'] }}</bdi></p>
                            </li>
                        @endforeach
                    </ol>
                </div>

                @if($order->isGuest())
                    {{-- No account: tell the buyer how to get back to this order. --}}
                    <div class="rounded-3xl border border-oud-300/60 bg-oud-300/15 p-6 text-sm leading-relaxed text-primary-800">
                        <div class="flex gap-3">
                            <svg class="mt-0.5 h-5 w-5 shrink-0 text-oud-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 4h12v16l-6-4-6 4z" /></svg>
                            <div class="space-y-2">
                                <p>{{ __('orders.guest.save_link', ['email' => $order->email]) }}</p>
                                <p>{{ __('orders.guest.find_later') }} <a href="{{ r('orders.lookup') }}" class="font-semibold underline underline-offset-2 hover:text-accent-500">{{ __('orders.guest.find_link') }}</a></p>
                                <p class="text-primary-800/60">{{ __('orders.guest.create_account') }}</p>
                            </div>
                        </div>
                    </div>
                @endif

                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2">
                    <a href="{{ $order->customerUrl() }}" class="btn-primary">{{ __('checkout.confirmation.view_order') }}</a>
                    <a href="{{ r('products.index') }}" class="btn-secondary">{{ __('checkout.confirmation.continue_shopping') }}</a>
                </div>
            </div>

            {{-- Order details --}}
            <div class="lg:col-span-7" data-reveal="up" data-reveal-delay="120">
                <div class="card relative overflow-hidden">
                    <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-oud-300 via-accent-400 to-oud-400" aria-hidden="true"></div>
                    <div class="flex flex-wrap items-baseline justify-between gap-3 p-6 sm:p-8">
                        <h2 class="font-heading text-xl text-primary-800">{{ __('orders.confirmation.summary') }}</h2>
                        <p class="text-sm text-primary-800/60">{{ rtrim(__('orders.confirmation.order_number'), ' #') }} <span class="font-semibold text-primary-800" dir="ltr">#{{ $order->number }}</span></p>
                    </div>

                    <div class="border-t border-primary-800/5 px-6 py-6 sm:px-8">
                        <h3 class="text-xs font-semibold uppercase tracking-[0.18em] text-primary-800/50 rtl:tracking-normal">{{ __('orders.thanks.items') }}</h3>
                        <ul class="mt-4 space-y-4">
                            @foreach($order->items as $item)
                                <li class="flex items-center gap-4">
                                    <img src="{{ $item->product?->primaryImageUrl() ?? asset(\App\Models\Product::FALLBACK_IMAGE) }}" alt="" loading="lazy"
                                         class="h-20 w-16 shrink-0 rounded-xl bg-sand-100 object-cover"
                                         onerror="this.src='{{ asset(\App\Models\Product::FALLBACK_IMAGE) }}'">
                                    <div class="min-w-0 flex-1 text-sm">
                                        <p class="font-medium text-primary-800"><bdi>{{ $item->display_name }}</bdi></p>
                                        <p class="mt-0.5 text-xs text-primary-800/55">
                                            @if($item->variant_label)<bdi>{{ $item->variant_label }}</bdi> · @endif× {{ $item->quantity }}
                                        </p>
                                    </div>
                                    <p class="text-sm font-semibold text-primary-800">{{ money($item->price * $item->quantity) }}</p>
                                </li>
                            @endforeach
                        </ul>

                        <dl class="mt-6 space-y-2.5 border-t border-primary-800/10 pt-5 text-sm">
                            <div class="flex items-center justify-between gap-4"><dt class="text-primary-800/70">{{ __('orders.summary.subtotal') }}</dt><dd class="font-medium text-primary-800">{{ money($order->subtotal) }}</dd></div>
                            <div class="flex items-center justify-between gap-4"><dt class="text-primary-800/70">{{ __('orders.summary.shipping') }}</dt><dd class="font-medium text-primary-800">{{ $order->shippingText() }}</dd></div>
                            <div class="flex items-baseline justify-between gap-4 border-t border-primary-800/10 pt-3"><dt class="font-semibold text-primary-800">{{ $order->hasVat() ? __('shop.vat.total_incl') : __('orders.summary.total') }}</dt><dd class="font-heading text-2xl text-primary-800">{{ money($order->total) }}</dd></div>
                            @if ($order->hasVat())
                                <div class="flex items-center justify-between gap-4 text-xs text-primary-800/50"><dt>{{ __('shop.vat.included', ['rate' => \App\Support\Vat::rateLabel((float) $order->vat_rate)]) }}</dt><dd>{{ money($order->vat_amount) }}</dd></div>
                            @endif
                        </dl>
                    </div>

                    <dl class="grid grid-cols-1 gap-6 border-t border-primary-800/5 bg-sand-50/70 px-6 py-6 text-sm sm:grid-cols-2 sm:px-8">
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-[0.18em] text-primary-800/50 rtl:tracking-normal">{{ __('checkout.sections.address') }}</dt>
                            <dd class="mt-2 leading-relaxed text-primary-800">
                                <bdi>{{ $order->name }}</bdi><br>
                                <bdi>{{ trim($order->address_line1 . ' ' . $order->address_line2) }}</bdi><br>
                                <bdi>{{ $order->postal_code }} {{ $order->city }}, {{ $order->country }}</bdi>
                            </dd>
                        </div>
                        <div class="space-y-4">
                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-[0.18em] text-primary-800/50 rtl:tracking-normal">{{ __('checkout.form.email') }}</dt>
                                <dd class="mt-2 break-all text-primary-800"><bdi>{{ $order->email }}</bdi></dd>
                            </div>
                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-[0.18em] text-primary-800/50 rtl:tracking-normal">{{ __('orders.summary.payment_method') }}</dt>
                                <dd class="mt-2 text-primary-800">{{ $paymentLabel }}</dd>
                            </div>
                        </div>
                    </dl>
                </div>
            </div>
        </div>
    </section>
</x-app-layout>
