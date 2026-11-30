@extends('layouts.admin', ['title' => __('admin.orders.show.page_title', ['id' => $order->id])])

@section('content')
@php
    $orderStatuses = ['pending', 'processing', 'shipped', 'delivered', 'cancelled'];
    $statusLabel = function (string $status): string {
        $key = 'admin.orders.status.' . $status;
        $translated = __($key);
        return $translated !== $key ? $translated : ucfirst($status);
    };
    $paymentMethodKey = 'admin_sales.payment_methods.' . $order->payment_method;
    $paymentMethod = ! $order->payment_method ? '—'
        : (\Illuminate\Support\Facades\Lang::has($paymentMethodKey) ? __($paymentMethodKey) : ucfirst(str_replace('_', ' ', $order->payment_method)));

    $subtotal = (float) $order->orderItems->sum(fn ($item) => $item->price * $item->quantity);
    $shipping = (float) ($order->shipping_cost ?? 0);
    $discount = (float) ($order->discount_amount ?? 0);
    $grandTotal = (float) ($order->total ?? ($subtotal + $shipping));
    $itemCount = (int) $order->orderItems->sum('quantity');
    $number = str_pad($order->id, 6, '0', STR_PAD_LEFT);
    $languages = ['nl' => 'Nederlands', 'en' => 'English', 'ar' => 'العربية'];
    $canReturns = auth()->user()->canManage('returns');
    $fmt = fn ($date) => $date->copy()->locale(app()->getLocale())->isoFormat('D MMM YYYY, HH:mm');

    // Activity: every dated step we know about, oldest first.
    $events = collect([
        ['at' => $order->created_at, 'label' => __('admin_sales.order.events.placed'), 'tone' => 'bg-primary-800'],
        ['at' => $order->paid_at, 'label' => __('admin_sales.order.events.paid'), 'tone' => 'bg-emerald-500'],
        ['at' => $order->invoiced_at, 'label' => __('admin_sales.order.events.invoiced', ['number' => $order->invoice_number]), 'tone' => 'bg-oud-400'],
        ['at' => $order->shipped_at, 'label' => __('admin_sales.order.events.shipped'), 'tone' => 'bg-accent-400'],
        ['at' => $order->delivered_at, 'label' => __('admin_sales.order.events.delivered'), 'tone' => 'bg-emerald-500'],
        ['at' => $order->review_requested_at, 'label' => __('admin_sales.order.events.review_requested'), 'tone' => 'bg-oud-400'],
    ]);
    if ($canReturns) {
        foreach ($order->returns as $orderReturn) {
            $events->push(['at' => $orderReturn->created_at, 'label' => __('admin_sales.order.events.return', ['number' => $orderReturn->credit_note_number]), 'tone' => 'bg-amber-500']);
            $events->push(['at' => $orderReturn->refunded_at, 'label' => __('admin_sales.order.events.refunded', ['number' => $orderReturn->credit_note_number]), 'tone' => 'bg-sky-500']);
        }
    }
    $events = $events->filter(fn ($event) => $event['at'] !== null)->sortBy(fn ($event) => $event['at']->getTimestamp())->values();
@endphp

<div class="admin-page">
    {{-- Header --}}
    <div class="space-y-4">
        <a href="{{ r('admin.orders.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-primary-800/60 transition hover:text-primary-800 print:hidden">
            <svg class="h-4 w-4 rtl:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
            </svg>
            {{ __('admin_sales.order.back') }}
        </a>

        <div class="admin-header lg:items-center">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-3">
                    <h1 class="admin-title">{{ __('admin.orders.show.heading', ['number' => $number]) }}</h1>
                    @include('admin.orders.partials.status-pill', ['status' => $order->status])
                    @include('admin.orders.partials.payment-pill', ['order' => $order])
                </div>
                <p class="admin-subtitle">
                    {{ __('admin.orders.show.placed_on', ['date' => $order->created_at->translatedFormat('M d, Y H:i')]) }}
                    <span class="mx-1 text-primary-800/30" aria-hidden="true">·</span>
                    {{ trans_choice('admin_sales.order.items_count', max($itemCount, 1), ['count' => $itemCount]) }}
                    <span class="mx-1 text-primary-800/30" aria-hidden="true">·</span>
                    <span class="font-semibold text-primary-800">{{ money($grandTotal) }}</span>
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2 print:hidden">
                @if ($order->hasInvoice())
                    <a href="{{ r('admin.orders.invoice', $order) }}" class="btn-secondary btn-sm">
                        @include('admin.partials.icon', ['name' => 'download', 'class' => 'h-4 w-4'])
                        {{ __('invoices.download', ['number' => $order->invoice_number]) }}
                    </a>
                @endif
                @if ($order->email)
                    <a href="mailto:{{ $order->email }}?subject={{ rawurlencode(__('admin.orders.show.heading', ['number' => $number])) }}" class="btn-ghost btn-sm">
                        @include('admin.partials.icon', ['name' => 'envelope', 'class' => 'h-4 w-4'])
                        {{ __('admin_sales.order.email_customer') }}
                    </a>
                @endif
                <button type="button" onclick="window.print()" class="btn-ghost btn-sm">
                    {{ __('admin.orders.actions.print') }}
                </button>
                @if ($order->status !== 'cancelled')
                    <form action="{{ r('admin.orders.update', $order) }}" method="POST"
                          onsubmit="return confirm(@js(__('admin_sales.order.cancel_confirm')))">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="status" value="cancelled">
                        <button type="submit" class="btn btn-sm text-red-700 hover:bg-red-50">{{ __('admin_sales.order.cancel') }}</button>
                    </form>
                @endif
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-[minmax(0,1fr)_22rem] xl:grid-cols-[minmax(0,1fr)_24rem]">
        {{-- Left: items, totals, returns --}}
        <div class="min-w-0 space-y-6">
            <section class="admin-card overflow-hidden">
                <div class="admin-card-header">
                    <h2 class="admin-card-title">{{ __('admin.orders.show.sections.order_items') }}</h2>
                    <span class="text-xs text-primary-800/50">{{ trans_choice('admin_sales.order.items_count', max($itemCount, 1), ['count' => $itemCount]) }}</span>
                </div>

                <div class="admin-table-wrap">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th scope="col">{{ __('admin.orders.show.table.product') }}</th>
                                <th scope="col" class="!text-end">{{ __('admin.orders.show.table.unit_price') }}</th>
                                <th scope="col" class="!text-end">{{ __('admin.orders.show.table.qty') }}</th>
                                <th scope="col" class="!text-end">{{ __('admin.orders.show.table.subtotal') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($order->orderItems as $item)
                                @php $product = $item->product; @endphp
                                <tr>
                                    <td class="min-w-[14rem]">
                                        <div class="flex items-center gap-3">
                                            <img
                                                src="{{ optional($product)->primaryImageUrl() ?? asset(\App\Models\Product::FALLBACK_IMAGE) }}"
                                                alt="{{ $item->display_name }}"
                                                width="56" height="56" loading="lazy"
                                                class="h-14 w-14 shrink-0 rounded-xl border border-primary-800/[0.06] object-cover"
                                                onerror="this.src='{{ asset(\App\Models\Product::FALLBACK_IMAGE) }}'">
                                            <div class="min-w-0">
                                                <p class="font-semibold"><bdi>{{ $item->display_name }}</bdi></p>
                                                @if ($item->variant_label)<p class="text-xs text-primary-800/60"><bdi>{{ $item->variant_label }}</bdi></p>@endif
                                            </div>
                                        </div>
                                    </td>
                                    <td class="whitespace-nowrap text-end tabular-nums text-primary-800/70">{{ money($item->price) }}</td>
                                    <td class="whitespace-nowrap text-end tabular-nums">× {{ $item->quantity }}</td>
                                    <td class="whitespace-nowrap text-end font-semibold tabular-nums">{{ money($item->price * $item->quantity) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Totals breakdown --}}
                <div class="border-t border-primary-800/[0.06] bg-sand-50/60 px-5 py-4">
                    <h3 class="sr-only">{{ __('admin.orders.show.sections.totals') }}</h3>
                    <dl class="ms-auto max-w-sm space-y-2 text-sm">
                        <div class="flex items-center justify-between gap-4">
                            <dt class="text-primary-800/60">{{ __('admin.orders.show.fields.subtotal') }}</dt>
                            <dd class="font-medium tabular-nums">{{ money($subtotal) }}</dd>
                        </div>
                        @if ($discount > 0)
                            <div class="flex items-center justify-between gap-4">
                                <dt class="text-primary-800/60">{{ filled($order->coupon_code) ? __('admin_sales.order.discount_code', ['code' => $order->coupon_code]) : __('admin_sales.order.discount') }}</dt>
                                <dd class="font-medium tabular-nums text-emerald-700">−{{ money($discount) }}</dd>
                            </div>
                        @endif
                        <div class="flex items-center justify-between gap-4">
                            <dt class="text-primary-800/60">{{ __('admin.orders.show.fields.shipping') }}</dt>
                            <dd class="font-medium">{{ $order->shippingText() }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-4 border-t border-primary-800/10 pt-3">
                            <dt class="font-semibold">{{ __('admin.orders.show.fields.grand_total') }}</dt>
                            <dd class="font-heading text-xl tabular-nums">{{ money($grandTotal) }}</dd>
                        </div>
                        {{-- VAT included in the total, as stored at checkout (older orders: unknown) --}}
                        <div class="flex items-center justify-between gap-4 text-xs">
                            <dt class="text-primary-800/50">{{ __('shop.vat.included', ['rate' => $order->hasVat() ? \App\Support\Vat::rateLabel((float) $order->vat_rate) : '—']) }}</dt>
                            <dd class="tabular-nums text-primary-800/60">{{ $order->hasVat() ? money($order->vat_amount) : '—' }}</dd>
                        </div>
                    </dl>
                </div>
            </section>

            @if ($canReturns)
                @include('admin.orders.partials.returns', ['order' => $order])
            @endif
        </div>

        {{-- Right: customer, status & shipping, documents, notes, activity --}}
        <aside class="min-w-0 space-y-6">
            {{-- Customer --}}
            <section class="admin-card">
                <div class="admin-card-header">
                    <h2 class="admin-card-title">{{ __('admin_sales.order.customer') }}</h2>
                    @if ($order->isGuest())
                        <span class="pill pill-neutral">{{ __('admin_sales.order.guest_checkout') }}</span>
                    @else
                        <span class="pill pill-gold">{{ __('admin_sales.order.account') }}</span>
                    @endif
                </div>
                <div class="admin-card-body space-y-4 text-sm">
                    <div>
                        <p class="font-semibold"><bdi>{{ $order->name ?? $order->user?->name ?? __('admin.orders.labels.guest') }}</bdi></p>
                        <dl class="mt-2 space-y-1.5">
                            <div class="flex items-center gap-2">
                                <dt class="sr-only">{{ __('admin.orders.show.fields.email') }}</dt>
                                <span class="text-primary-800/40">@include('admin.partials.icon', ['name' => 'envelope', 'class' => 'h-4 w-4'])</span>
                                <dd class="min-w-0 break-all">
                                    @if ($order->email ?? $order->user?->email)
                                        <a href="mailto:{{ $order->email ?? $order->user?->email }}" class="hover:text-accent-500">{{ $order->email ?? $order->user?->email }}</a>
                                    @else
                                        -
                                    @endif
                                </dd>
                            </div>
                            <div class="flex items-center gap-2">
                                <dt class="sr-only">{{ __('admin.orders.show.fields.phone') }}</dt>
                                <svg class="h-4 w-4 text-primary-800/40" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 0 0 2.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 0 1-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 0 0-1.091-.852H4.5A2.25 2.25 0 0 0 2.25 4.5v2.25Z" /></svg>
                                <dd dir="ltr">
                                    @if ($order->phone)
                                        <a href="tel:{{ preg_replace('/[^0-9+]/', '', $order->phone) }}" class="hover:text-accent-500">{{ $order->phone }}</a>
                                    @else
                                        -
                                    @endif
                                </dd>
                            </div>
                        </dl>
                    </div>

                    <div class="border-t border-primary-800/[0.06] pt-4">
                        <p class="text-xs font-medium text-primary-800/50">{{ __('admin_sales.order.shipping_address') }}</p>
                        <p class="mt-1 leading-relaxed">
                            {{ $order->shipping_address ?? $order->address_line1 ?? __('admin.orders.labels.not_specified') }}
                            @if (!empty($order->address_line2))
                                <br>{{ $order->address_line2 }}
                            @endif
                            @if (!empty($order->city) || !empty($order->postal_code) || !empty($order->country))
                                <br>{{ trim(($order->postal_code ?? '') . ' ' . ($order->city ?? '')) }}{{ !empty($order->country) ? ', ' . $order->country : '' }}
                            @endif
                        </p>
                    </div>

                    <dl class="grid grid-cols-2 gap-3 border-t border-primary-800/[0.06] pt-4">
                        <div>
                            <dt class="text-xs font-medium text-primary-800/50">{{ __('admin.orders.show.fields.payment_method') }}</dt>
                            <dd class="mt-1">{{ $paymentMethod }}</dd>
                            @if ($order->paid_at)
                                <dd class="text-xs text-primary-800/50">{{ __('admin_sales.order.paid_on', ['date' => $order->paid_at->copy()->locale(app()->getLocale())->isoFormat('D MMM YYYY')]) }}</dd>
                            @endif
                        </div>
                        <div>
                            <dt class="text-xs font-medium text-primary-800/50">{{ __('admin_sales.order.language') }}</dt>
                            <dd class="mt-1">{{ $languages[$order->locale] ?? '—' }}</dd>
                        </div>
                        @if ($order->payment_reference)
                            <div class="col-span-2">
                                <dt class="text-xs font-medium text-primary-800/50">{{ __('admin_sales.order.reference') }}</dt>
                                <dd class="mt-1 break-all font-mono text-xs" dir="ltr">{{ $order->payment_reference }}</dd>
                            </div>
                        @endif
                    </dl>
                </div>
            </section>

            {{-- Status + shipment (one form, as the controller expects) --}}
            <section class="admin-card print:hidden">
                <div class="admin-card-header">
                    <h2 class="admin-card-title">{{ __('admin_sales.order.status_and_shipping') }}</h2>
                    @if ($order->shipped_at)
                        <span class="text-xs text-primary-800/50">{{ __('admin.orders.tracking.shipped_on', ['date' => $order->shipped_at->locale(app()->getLocale())->isoFormat('D MMM YYYY')]) }}</span>
                    @endif
                </div>
                <form action="{{ r('admin.orders.update', $order) }}" method="POST" class="admin-card-body space-y-4">
                    @csrf
                    @method('PATCH')
                    <div>
                        <label for="status" class="admin-label">{{ __('admin.orders.show.sections.update_status') }}</label>
                        <select id="status" name="status" class="admin-input">
                            @foreach ($orderStatuses as $status)
                                <option value="{{ $status }}" @selected($order->status === $status)>{{ $statusLabel($status) }}</option>
                            @endforeach
                        </select>
                        @error('status')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>

                    {{-- Shipment: carrier + track & trace --}}
                    <fieldset class="space-y-3 rounded-xl bg-sand-50 p-3.5">
                        <legend class="float-start mb-1 flex items-center gap-2 text-sm font-semibold">
                            @include('admin.partials.icon', ['name' => 'truck', 'class' => 'h-4 w-4 text-primary-800/50'])
                            {{ __('admin.orders.tracking.title') }}
                        </legend>
                        <div class="clear-both">
                            <label for="tracking_carrier" class="admin-label">{{ __('admin.orders.tracking.carrier') }}</label>
                            <select id="tracking_carrier" name="tracking_carrier" class="admin-input">
                                <option value="">{{ __('admin.orders.tracking.carrier_none') }}</option>
                                @foreach (config('shop.carriers') as $key => $carrier)
                                    <option value="{{ $key }}" @selected(old('tracking_carrier', $order->tracking_carrier) === $key)>{{ $carrier['name'] ?? __('admin.orders.tracking.other') }}</option>
                                @endforeach
                            </select>
                            @error('tracking_carrier')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="tracking_number" class="admin-label">{{ __('admin.orders.tracking.number') }}</label>
                            <input id="tracking_number" name="tracking_number" dir="ltr" autocomplete="off" value="{{ old('tracking_number', $order->tracking_number) }}" class="admin-input font-mono">
                            @error('tracking_number')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="tracking_url" class="admin-label">{{ __('admin.orders.tracking.url') }}</label>
                            <input id="tracking_url" name="tracking_url" type="url" dir="ltr" placeholder="https://" value="{{ old('tracking_url', $order->tracking_url) }}" class="admin-input">
                            <p class="admin-help">{{ __('admin.orders.tracking.url_hint') }}</p>
                            @error('tracking_url')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                        </div>
                        @if ($order->trackingUrl())
                            <a href="{{ $order->trackingUrl() }}" target="_blank" rel="noopener noreferrer" class="link-arrow text-xs">
                                {{ __('admin.orders.tracking.open') }}
                                <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" /></svg>
                            </a>
                        @endif
                    </fieldset>
                    <p class="admin-help mt-0 leading-relaxed">{{ __('admin.orders.tracking.email_hint') }}</p>

                    <button type="submit" class="btn-accent btn-sm w-full">
                        {{ __('admin.orders.actions.save_status') }}
                    </button>
                </form>
            </section>

            {{-- Documents --}}
            <section class="admin-card">
                <div class="admin-card-header">
                    <h2 class="admin-card-title">{{ __('admin_sales.order.documents') }}</h2>
                </div>
                <div class="admin-card-body space-y-3 text-sm">
                    @if ($order->hasInvoice())
                        <a href="{{ r('admin.orders.invoice', $order) }}" class="flex items-center gap-3 rounded-xl border border-primary-800/[0.06] p-3 transition hover:border-accent-400/40 hover:bg-accent-50/40">
                            <span class="stat-icon h-9 w-9">@include('admin.partials.icon', ['name' => 'download', 'class' => 'h-4 w-4'])</span>
                            <span class="min-w-0 font-medium">{{ __('invoices.download', ['number' => $order->invoice_number]) }}</span>
                        </a>
                        @php
                            $missing = \App\Support\Invoices::missingBusinessDetails();
                        @endphp
                        @if ($missing)
                            <p class="rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs text-amber-900">{{ __('invoices.admin_missing', ['fields' => implode(', ', $missing)]) }}</p>
                        @endif
                    @else
                        <p class="text-primary-800/60">{{ __('admin_sales.order.invoice_pending') }}</p>
                    @endif
                    @if ($canReturns)
                        <a href="#returns" class="link-arrow text-xs print:hidden">
                            {{ trans_choice('admin_sales.order.returns_summary', $order->returns->count(), ['count' => $order->returns->count()]) }}
                            <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m9 5 7 7-7 7" /></svg>
                        </a>
                    @endif
                </div>
            </section>

            @if ($order->notes)
                <section class="admin-card">
                    <div class="admin-card-header">
                        <h2 class="admin-card-title">{{ __('admin.orders.show.sections.notes') }}</h2>
                    </div>
                    <p class="admin-card-body whitespace-pre-line text-sm leading-relaxed text-primary-800/80" dir="auto">{{ $order->notes }}</p>
                </section>
            @endif

            {{-- Activity --}}
            @if ($events->isNotEmpty())
                <section class="admin-card">
                    <div class="admin-card-header">
                        <h2 class="admin-card-title">{{ __('admin_sales.order.activity') }}</h2>
                    </div>
                    <ol class="admin-card-body">
                        @foreach ($events as $event)
                            <li class="relative flex gap-3 pb-4 last:pb-0">
                                @unless ($loop->last)
                                    <span class="absolute start-[5px] top-4 h-full w-px bg-primary-800/10" aria-hidden="true"></span>
                                @endunless
                                <span class="relative mt-1.5 h-[11px] w-[11px] shrink-0 rounded-full ring-4 ring-white {{ $event['tone'] }}" aria-hidden="true"></span>
                                <div class="min-w-0 text-sm">
                                    <p class="font-medium">{{ $event['label'] }}</p>
                                    <time class="text-xs text-primary-800/50" datetime="{{ $event['at']->toIso8601String() }}">{{ $fmt($event['at']) }}</time>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                </section>
            @endif
        </aside>
    </div>
</div>
@endsection
