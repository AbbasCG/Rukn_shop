<x-app-layout :title="__('seo.order_title', ['number' => $order->number])" :noindex="true">
    @php
        $status = strtolower((string) $order->status);
        $statusColors = [
            'pending' => 'bg-amber-50 text-amber-800 ring-amber-200',
            'paid' => 'bg-sand-100 text-primary-800 ring-oud-300',
            'processing' => 'bg-sand-100 text-primary-800 ring-oud-300',
            'shipped' => 'bg-accent-50 text-accent-700 ring-accent-200',
            'delivered' => 'bg-emerald-50 text-emerald-800 ring-emerald-200',
            'completed' => 'bg-emerald-50 text-emerald-800 ring-emerald-200',
            'cancelled' => 'bg-neutral-100 text-neutral-700 ring-neutral-200',
            'refunded' => 'bg-rose-50 text-rose-800 ring-rose-200',
        ];
        $statusClass = $statusColors[$status] ?? 'bg-neutral-100 text-neutral-700 ring-neutral-200';

        // Timeline: placed -> being prepared -> on its way -> delivered.
        $steps = ['placed', 'processing', 'shipped', 'delivered'];
        $current = match ($status) {
            'pending' => 0,
            'paid', 'processing' => 1,
            'shipped' => 2,
            'delivered', 'completed' => 3,
            default => null,
        };

        $paymentLabel = match ($order->payment_method) {
            'mollie' => __('checkout.payment.online'),
            'cod' => __('checkout.payment.cod'),
            null, '' => '-',
            default => ucfirst(str_replace('_', ' ', $order->payment_method)),
        };
        $isOwner = auth()->check() && auth()->id() === $order->user_id;
        $locale = app()->getLocale();
    @endphp

    <div class="relative overflow-hidden">
        <div class="pattern-star absolute inset-x-0 top-0 h-64 opacity-50 [mask-image:linear-gradient(to_bottom,#000,transparent)] print:hidden" aria-hidden="true"></div>

        <div class="container-x relative max-w-6xl pb-20 pt-10 text-start md:pb-28 md:pt-14">
            @if($isOwner)
                <a href="{{ r('orders.index') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-primary-800/70 transition hover:text-primary-800 print:hidden">
                    <svg class="h-4 w-4 rtl:rotate-180" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" /></svg>
                    {{ __('orders.actions.back_to_orders') }}
                </a>
            @endif

            {{-- Header --}}
            <header class="mt-6 flex flex-col gap-5 md:flex-row md:items-end md:justify-between">
                <div>
                    <p class="eyebrow">{{ __('orders.details.title') }}</p>
                    <h1 class="display-md mt-3">{{ rtrim(__('orders.table.order_number'), ' #') }} <span dir="ltr">#{{ $order->number }}</span></h1>
                    <p class="mt-2 text-sm text-primary-800/60">{{ __('orders.account.placed_on', ['date' => $order->created_at->locale($locale)->isoFormat('D MMMM YYYY, HH:mm')]) }}</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-2 rounded-full px-4 py-1.5 text-sm font-semibold ring-1 {{ $statusClass }}">
                        <span class="h-1.5 w-1.5 rounded-full bg-current" aria-hidden="true"></span>
                        {{ __('orders.status.' . $order->status) }}
                    </span>
                    <x-payment-status :status="$order->payment_status" :order-status="$order->status" :method="$order->payment_method" />
                </div>
            </header>

            {{-- Progress --}}
            <section class="card mt-8 p-6 sm:p-8" aria-labelledby="order-progress-title">
                <h2 id="order-progress-title" class="sr-only">{{ __('orders.progress.label') }}</h2>
                @if($current !== null)
                    <div class="relative">
                        <div class="absolute inset-x-[12.5%] top-5 h-0.5 rounded-full bg-primary-800/10" aria-hidden="true">
                            <div class="absolute inset-y-0 start-0 rounded-full bg-gradient-to-r from-oud-400 to-accent-400 rtl:bg-gradient-to-l" style="width: {{ round($current / 3 * 100) }}%"></div>
                        </div>
                        <ol class="relative grid grid-cols-4 gap-2">
                            @foreach($steps as $i => $step)
                                @php $state = $i < $current ? 'done' : ($i === $current ? 'current' : 'upcoming'); @endphp
                                <li class="flex flex-col items-center text-center" @if($state === 'current') aria-current="step" @endif>
                                    <span class="flex h-10 w-10 items-center justify-center rounded-full transition
                                        {{ $state === 'done' ? 'bg-primary-800 text-white' : '' }}
                                        {{ $state === 'current' ? 'bg-accent-400 text-white ring-4 ring-accent-400/20' : '' }}
                                        {{ $state === 'upcoming' ? 'border border-primary-800/15 bg-white text-primary-800/30' : '' }}">
                                        @if($state === 'done' || ($state === 'current' && $step === 'delivered'))
                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
                                        @else
                                            <span class="h-2 w-2 rounded-full bg-current" aria-hidden="true"></span>
                                        @endif
                                    </span>
                                    <span class="mt-3 text-xs font-semibold sm:text-sm {{ $state === 'upcoming' ? 'text-primary-800/40' : 'text-primary-800' }}">{{ __('orders.progress.' . $step) }}</span>
                                </li>
                            @endforeach
                        </ol>
                    </div>
                @else
                    <p class="flex items-center gap-3 text-sm text-primary-800/80">
                        <svg class="h-5 w-5 shrink-0 text-primary-800/50" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9" /><path stroke-linecap="round" d="M12 8v4M12 16h.01" /></svg>
                        {{ __('orders.progress.' . ($status === 'refunded' ? 'refunded' : 'cancelled')) }}
                    </p>
                @endif

                @if ($order->shipped_at && in_array($order->status, ['shipped', 'delivered'], true))
                    {{-- Track & trace --}}
                    <div class="mt-8 flex flex-col gap-4 rounded-2xl bg-sand-100 p-5 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex gap-3">
                            <svg class="mt-0.5 h-6 w-6 shrink-0 text-oud-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 7h11v9H3zM14 10h4l3 3v3h-7M7.5 19a1.5 1.5 0 100-3 1.5 1.5 0 000 3zM17.5 19a1.5 1.5 0 100-3 1.5 1.5 0 000 3z" /></svg>
                            <div>
                                <p class="text-sm font-semibold text-primary-800">{{ __('orders.tracking.shipped_on', ['date' => $order->shipped_at->locale($locale)->isoFormat('D MMMM YYYY')]) }}</p>
                                @if ($order->hasTracking())
                                    <p class="mt-1 text-sm text-primary-800/65">
                                        {{ $order->carrierName() ? __('orders.tracking.carrier_number', ['carrier' => $order->carrierName()]) : __('orders.tracking.number') }}:
                                        <span class="font-mono font-medium text-primary-800" dir="ltr">{{ $order->tracking_number }}</span>
                                    </p>
                                @else
                                    <p class="mt-1 text-sm text-primary-800/65">{{ __('orders.tracking.no_tracking') }}</p>
                                @endif
                            </div>
                        </div>
                        @if ($order->trackingUrl())
                            <a href="{{ $order->trackingUrl() }}" target="_blank" rel="noopener noreferrer" class="btn-primary btn-sm shrink-0 print:hidden">
                                {{ __('orders.tracking.track') }}
                                <svg class="h-3.5 w-3.5 rtl:-scale-x-100" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M14 5h5v5M19 5l-8 8M10 5H5v14h14v-5" /></svg>
                            </a>
                        @endif
                    </div>
                @endif
            </section>

            @if ($order->canBeReviewed() && $order->access_token && $order->reviewableProducts()->isNotEmpty())
                {{-- Delivered: invite the buyer to review --}}
                <div class="relative mt-6 flex flex-col gap-4 overflow-hidden rounded-3xl bg-primary-800 p-6 text-white sm:flex-row sm:items-center sm:justify-between sm:p-8 print:hidden">
                    <div class="pattern-star absolute inset-0 opacity-30" aria-hidden="true"></div>
                    <div class="relative flex gap-4">
                        <svg class="h-8 w-8 shrink-0 text-oud-300" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M10 15l-5.878 3.09 1.123-6.545L.489 6.91l6.572-.955L10 0l2.939 5.955 6.572.955-4.756 4.635 1.123 6.545z" /></svg>
                        <div>
                            <p class="font-heading text-lg">{{ __('reviews.order_cta.title') }}</p>
                            <p class="mt-1 text-sm text-white/70">{{ __('reviews.order_cta.text') }}</p>
                        </div>
                    </div>
                    <a href="{{ $order->reviewUrl($locale) }}" class="btn-light relative shrink-0">{{ __('reviews.order_cta.button') }}</a>
                </div>
            @endif

            <div class="mt-8 grid grid-cols-1 gap-8 lg:grid-cols-12">
                <div class="space-y-6 lg:col-span-7 xl:col-span-8">
                    {{-- Items --}}
                    <section class="card p-6 sm:p-8 print:shadow-none" aria-labelledby="order-items-title">
                        <h2 id="order-items-title" class="font-heading text-xl text-primary-800">{{ __('orders.details.items') }}</h2>
                        <ul class="mt-6 divide-y divide-primary-800/5">
                            @forelse($order->items as $item)
                                @php $product = $item->product; @endphp
                                <li class="flex gap-4 py-4 first:pt-0 last:pb-0">
                                    <img src="{{ optional($product)->primaryImageUrl() ?? asset(\App\Models\Product::FALLBACK_IMAGE) }}" alt="" loading="lazy"
                                         class="h-24 w-20 shrink-0 rounded-xl bg-sand-100 object-cover"
                                         onerror="this.src='{{ asset(\App\Models\Product::FALLBACK_IMAGE) }}'">
                                    <div class="flex min-w-0 flex-1 flex-col justify-center">
                                        @if($product && $product->is_active)
                                            <a href="{{ r('products.show', $product) }}" class="font-medium text-primary-800 transition hover:text-accent-500"><bdi>{{ $item->display_name }}</bdi></a>
                                        @else
                                            <p class="font-medium text-primary-800"><bdi>{{ $item->display_name }}</bdi></p>
                                        @endif
                                        @if($item->variant_label)<p class="mt-1"><span class="chip"><bdi>{{ $item->variant_label }}</bdi></span></p>@endif
                                        <p class="mt-2 text-xs text-primary-800/55">
                                            <span class="sr-only">{{ __('orders.items.quantity') }}:</span>{{ $item->quantity }} × {{ money($item->price) }}
                                        </p>
                                    </div>
                                    <div class="flex flex-col justify-center text-end">
                                        <span class="sr-only">{{ __('orders.items.item_total') }}:</span>
                                        <span class="text-sm font-semibold text-primary-800">{{ money($item->quantity * $item->price) }}</span>
                                    </div>
                                </li>
                            @empty
                                <li class="py-8 text-center text-sm text-primary-800/60">{{ __('orders.items.no_items') }}</li>
                            @endforelse
                        </ul>
                    </section>

                    {{-- Shipping info --}}
                    <section class="card p-6 sm:p-8 print:shadow-none" aria-labelledby="order-shipping-title">
                        <h2 id="order-shipping-title" class="font-heading text-xl text-primary-800">{{ __('orders.details.shipping_info') }}</h2>
                        <dl class="mt-6 grid grid-cols-1 gap-5 text-sm sm:grid-cols-2">
                            <div>
                                <dt class="text-primary-800/55">{{ __('orders.shipping.name') }}</dt>
                                <dd class="mt-1 font-medium text-primary-800"><bdi>{{ $order->name }}</bdi></dd>
                            </div>
                            <div>
                                <dt class="text-primary-800/55">{{ __('orders.shipping.phone') }}</dt>
                                <dd class="mt-1 font-medium text-primary-800" dir="ltr">{{ $order->phone ?: '-' }}</dd>
                            </div>
                            <div>
                                <dt class="text-primary-800/55">{{ __('orders.shipping.address') }}</dt>
                                <dd class="mt-1 font-medium text-primary-800">
                                    <bdi>{{ $order->address_line1 }}</bdi>
                                    @if($order->address_line2)<br><bdi>{{ $order->address_line2 }}</bdi>@endif
                                </dd>
                            </div>
                            <div>
                                <dt class="text-primary-800/55">{{ __('orders.shipping.postal_code') }} · {{ __('orders.shipping.city') }}</dt>
                                <dd class="mt-1 font-medium text-primary-800"><bdi>{{ $order->postal_code }}</bdi> <bdi>{{ $order->city }}</bdi></dd>
                            </div>
                            <div>
                                <dt class="text-primary-800/55">{{ __('orders.shipping.country') }}</dt>
                                <dd class="mt-1 font-medium text-primary-800"><bdi>{{ $order->country }}</bdi></dd>
                            </div>
                        </dl>
                    </section>

                    @if($order->notes)
                        <section class="card p-6 sm:p-8 print:shadow-none">
                            <h2 class="font-heading text-xl text-primary-800">{{ __('orders.details.notes') }}</h2>
                            <p class="mt-3 text-sm leading-relaxed text-primary-800/80">{{ $order->notes }}</p>
                        </section>
                    @endif

                    @if ($status === 'delivered')
                        {{-- How to send something back --}}
                        <section class="rounded-3xl border border-primary-800/10 bg-white/60 p-6 sm:p-8 print:hidden">
                            <h2 class="font-heading text-lg text-primary-800">{{ __('returns.request.title') }}</h2>
                            <p class="mt-2 text-sm leading-relaxed text-primary-800/70">{{ __('returns.request.text', ['days' => (int) config('shop.returns.days')]) }}</p>
                            <div class="mt-5 flex flex-wrap gap-3">
                                <a href="{{ r('withdrawal-form') }}" class="btn-secondary btn-sm">{{ __('footer.links.withdrawal') }}</a>
                                <a href="{{ r('shipping-returns') }}" class="btn-ghost btn-sm">{{ __('returns.request.policy') }}</a>
                            </div>
                        </section>
                    @endif
                </div>

                {{-- Summary --}}
                <aside class="lg:col-span-5 xl:col-span-4">
                    <div class="space-y-6 lg:sticky lg:top-28">
                        <section class="card relative overflow-hidden p-6 sm:p-8 print:shadow-none" aria-labelledby="order-summary-title">
                            <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-oud-300 via-accent-400 to-oud-400" aria-hidden="true"></div>
                            <h2 id="order-summary-title" class="font-heading text-xl text-primary-800">{{ __('orders.details.summary') }}</h2>
                            <dl class="mt-6 space-y-3 text-sm">
                                <div class="flex items-center justify-between gap-4">
                                    <dt class="text-primary-800/70">{{ __('orders.summary.subtotal') }}</dt>
                                    <dd class="font-medium text-primary-800">{{ money($order->subtotal) }}</dd>
                                </div>
                                <div class="flex items-center justify-between gap-4">
                                    <dt class="text-primary-800/70">{{ __('orders.summary.shipping') }}</dt>
                                    <dd class="text-end font-medium text-primary-800">{{ $order->shippingText() }}</dd>
                                </div>
                                <div class="flex items-baseline justify-between gap-4 border-t border-primary-800/10 pt-4">
                                    <dt class="font-semibold text-primary-800">{{ __('orders.summary.total') }}</dt>
                                    <dd class="font-heading text-2xl text-primary-800">{{ money($order->total) }}</dd>
                                </div>
                            </dl>
                            @if ($order->hasVat())
                                <p class="mt-1 text-end text-xs text-primary-800/50">{{ __('shop.vat.included', ['rate' => \App\Support\Vat::rateLabel((float) $order->vat_rate)]) }}: {{ money($order->vat_amount) }}</p>
                            @endif

                            <dl class="mt-6 space-y-3 border-t border-primary-800/10 pt-5 text-sm">
                                <div class="flex items-center justify-between gap-4">
                                    <dt class="text-primary-800/70">{{ __('orders.summary.payment_method') }}</dt>
                                    <dd class="text-end font-medium text-primary-800">{{ $paymentLabel }}</dd>
                                </div>
                            </dl>

                            @if (($order->hasInvoice() && $order->access_token) || ($order->access_token && $order->returns->isNotEmpty()))
                                <div class="mt-6 space-y-3 border-t border-primary-800/10 pt-5 print:hidden">
                                    @if ($order->hasInvoice() && $order->access_token)
                                        <a href="{{ $order->invoiceUrl($locale) }}" class="flex items-center gap-3 rounded-2xl bg-sand-100 px-4 py-3 text-sm font-semibold text-primary-800 transition hover:bg-sand-200">
                                            <svg class="h-5 w-5 shrink-0 text-oud-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M7 3h7l5 5v13H7zM14 3v5h5M12 11v6M9 14l3 3 3-3" /></svg>
                                            {{ __('invoices.download', ['number' => $order->invoice_number]) }}
                                        </a>
                                    @endif
                                    {{-- Returns: credit notes and refund status --}}
                                    @if ($order->access_token && $order->returns->isNotEmpty())
                                        <p class="pt-1 text-xs font-semibold uppercase tracking-[0.18em] text-primary-800/50 rtl:tracking-normal">{{ __('returns.customer.title') }}</p>
                                        @foreach ($order->returns as $return)
                                            <p class="text-xs leading-relaxed text-primary-800/70">
                                                {{ __('returns.customer.line', ['number' => $return->credit_note_number, 'amount' => money($return->total)]) }}
                                                · {{ $return->isRefunded() ? __('returns.customer.refunded', ['date' => $return->refunded_at->translatedFormat('j F Y')]) : __('returns.customer.pending') }}
                                                · <a href="{{ $return->setRelation('order', $order)->creditNoteUrl($locale) }}" class="font-semibold text-primary-800 underline underline-offset-2">PDF</a>
                                            </p>
                                        @endforeach
                                    @endif
                                </div>
                            @endif
                        </section>

                        {{-- Help --}}
                        <section class="rounded-3xl bg-sand-100 p-6 print:hidden">
                            <h2 class="font-heading text-base text-primary-800">{{ __('orders.help.title') }}</h2>
                            <p class="mt-1 text-sm text-primary-800/65">{{ __('orders.help.text', ['number' => '#' . $order->number]) }}</p>
                            <a href="{{ r('contact') }}" class="link-arrow mt-4 text-sm">
                                {{ __('orders.help.button') }}
                                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M13 6l6 6-6 6" /></svg>
                            </a>
                        </section>
                    </div>
                </aside>
            </div>
        </div>
    </div>
</x-app-layout>
