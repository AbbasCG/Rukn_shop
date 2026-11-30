{{-- Returns & credit notes for this order (admin). --}}
@php
    $returns = $order->returns()->with('items.orderItem')->get();
    $left = \App\Support\CreditNotes::returnableItems($order);
    $canReturn = \App\Support\CreditNotes::canReturn($order);
    $shippingLeft = \App\Support\CreditNotes::refundableShipping($order);
    $paidOnline = $order->payment_method === 'mollie';
@endphp
<section id="returns" class="admin-card scroll-mt-24">
    <div class="admin-card-header">
        <h2 class="admin-card-title">{{ __('returns.title') }}</h2>
        @if ($returns->isNotEmpty())
            <span class="text-xs text-primary-800/50">{{ trans_choice('admin_sales.order.returns_summary', $returns->count(), ['count' => $returns->count()]) }}</span>
        @endif
    </div>

    <div class="admin-card-body space-y-6">
        @if ($returns->isEmpty())
            <p class="text-sm text-primary-800/60">{{ __('returns.none') }}</p>
        @else
            {{-- Timeline: one entry per credit note --}}
            <ol class="space-y-0">
                @foreach ($returns as $return)
                    <li class="relative flex gap-4 pb-6 last:pb-0">
                        @unless ($loop->last)
                            <span class="absolute start-[15px] top-9 bottom-0 w-px bg-primary-800/10" aria-hidden="true"></span>
                        @endunless
                        <span class="relative flex h-8 w-8 shrink-0 items-center justify-center rounded-full {{ $return->isRefunded() ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}" aria-hidden="true">
                            @if ($return->isRefunded())
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg>
                            @else
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 15 3 9m0 0 6-6M3 9h12a6 6 0 0 1 0 12h-3" /></svg>
                            @endif
                        </span>

                        <div class="min-w-0 flex-1 rounded-xl border border-primary-800/[0.06] p-4">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <p class="font-semibold text-primary-800">{{ $return->credit_note_number }}</p>
                                    <p class="text-xs text-primary-800/50">{{ $return->created_at->translatedFormat('j M Y') }}</p>
                                </div>
                                <div class="text-end">
                                    <p class="font-heading text-lg tabular-nums text-primary-800">{{ money($return->total) }}</p>
                                    @if ($return->isRefunded())
                                        <span class="pill pill-success">{{ __('returns.refunded_on', ['date' => $return->refunded_at->translatedFormat('j M Y')]) }}</span>
                                    @else
                                        <span class="pill pill-warning">{{ __('returns.not_refunded') }}</span>
                                    @endif
                                </div>
                            </div>

                            <ul class="mt-3 space-y-0.5 text-sm text-primary-800/80">
                                @foreach ($return->items as $line)
                                    <li>{{ $line->quantity }} × <bdi>{{ $line->orderItem?->full_name }}</bdi></li>
                                @endforeach
                                @if ((float) $return->shipping_amount > 0)
                                    <li>{{ __('returns.shipping') }}</li>
                                @endif
                            </ul>
                            @if ($return->restocked && $return->items->isNotEmpty())
                                <p class="mt-2 text-xs text-emerald-700">↺ {{ __('returns.restocked') }}</p>
                            @endif
                            @if ($return->reason)
                                <p class="mt-2 text-xs italic text-primary-800/60" dir="auto">“{{ $return->reason }}”</p>
                            @endif

                            <div class="mt-4 flex flex-wrap items-center gap-3 border-t border-primary-800/[0.06] pt-3">
                                <a href="{{ r('admin.returns.credit-note', ['return' => $return->id]) }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-primary-800 hover:text-accent-500">
                                    @include('admin.partials.icon', ['name' => 'download', 'class' => 'h-4 w-4'])
                                    {{ __('returns.download') }}
                                </a>
                                @unless ($return->isRefunded())
                                    <form method="POST" action="{{ r('admin.returns.refunded', ['return' => $return->id]) }}" class="ms-auto"
                                          onsubmit="return confirm(@js(__('returns.mark_refunded_confirm', ['amount' => money($return->total)])))">
                                        @csrf
                                        <input type="hidden" name="notify" value="1">
                                        <button type="submit" class="btn-primary btn-sm">{{ __('returns.mark_refunded') }}</button>
                                    </form>
                                    <p class="w-full text-xs text-primary-800/60">{{ __($paidOnline ? 'returns.how_to_refund_online' : 'returns.how_to_refund_bank', ['amount' => money($return->total)]) }}</p>
                                @endunless
                            </div>
                        </div>
                    </li>
                @endforeach
            </ol>
        @endif

        @if ($canReturn)
            <form method="POST" action="{{ r('admin.orders.returns.store', $order) }}" class="space-y-4 rounded-xl border border-dashed border-primary-800/15 bg-sand-50/60 p-5"
                  onsubmit="return confirm(@js(__('returns.confirm')))" x-data="{ refunded: false }">
                @csrf
                <div>
                    <h3 class="font-semibold text-primary-800">{{ __('returns.new') }}</h3>
                    <p class="admin-help mt-1">{{ __('returns.help', ['invoice' => $order->invoice_number ?? '—']) }}</p>
                </div>

                <div class="divide-y divide-primary-800/[0.06] rounded-xl border border-primary-800/[0.06] bg-white">
                    @foreach ($order->orderItems as $item)
                        @php $max = (int) $left->get($item->id, 0); @endphp
                        <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3 text-sm {{ $max === 0 ? 'opacity-50' : '' }}">
                            <span class="min-w-0 text-primary-800"><bdi>{{ $item->full_name }}</bdi> <span class="text-primary-800/50">· {{ money($item->price) }}</span></span>
                            <label class="flex items-center gap-2 text-primary-800/70">
                                {{ __('returns.returned_qty') }}
                                <input type="number" name="quantities[{{ $item->id }}]" min="0" max="{{ $max }}" value="{{ old('quantities.' . $item->id, 0) }}" @disabled($max === 0)
                                       class="admin-input w-20 py-1.5 text-center">
                                {{ __('returns.of', ['count' => $max]) }}
                            </label>
                        </div>
                    @endforeach
                </div>

                <div class="space-y-3">
                    @if ($shippingLeft > 0)
                        <label class="flex items-start gap-2.5 text-sm text-primary-800">
                            <input type="checkbox" name="refund_shipping" value="1" class="mt-0.5 rounded border-primary-800/20 text-accent-400 focus:ring-accent-400/30" @checked(old('refund_shipping'))>
                            <span>{{ __('returns.refund_shipping', ['amount' => money($shippingLeft)]) }}<span class="block text-xs text-primary-800/50">{{ __('returns.refund_shipping_hint') }}</span></span>
                        </label>
                    @endif
                    <label class="flex items-start gap-2.5 text-sm text-primary-800">
                        <input type="checkbox" name="restock" value="1" class="mt-0.5 rounded border-primary-800/20 text-accent-400 focus:ring-accent-400/30" @checked(old('restock', true))>
                        <span>{{ __('returns.restock') }}<span class="block text-xs text-primary-800/50">{{ __('returns.restock_hint') }}</span></span>
                    </label>
                    <label class="flex items-start gap-2.5 text-sm text-primary-800">
                        <input type="checkbox" name="refunded" value="1" class="mt-0.5 rounded border-primary-800/20 text-accent-400 focus:ring-accent-400/30" x-model="refunded" @checked(old('refunded'))>
                        <span>{{ __('returns.refunded_now') }}</span>
                    </label>
                    <label class="ms-6 flex items-start gap-2.5 text-sm text-primary-800" x-show="refunded" x-cloak>
                        <input type="checkbox" name="notify" value="1" class="mt-0.5 rounded border-primary-800/20 text-accent-400 focus:ring-accent-400/30" checked>
                        <span>{{ __('returns.notify') }}</span>
                    </label>
                </div>

                <label class="block">
                    <span class="admin-label">{{ __('returns.reason') }}</span>
                    <input type="text" name="reason" maxlength="500" value="{{ old('reason') }}" class="admin-input">
                </label>

                @if ($errors->return->any())
                    <p class="rounded-xl bg-red-50 px-3 py-2 text-sm text-red-700">{{ $errors->return->first() }}</p>
                @endif

                <button type="submit" class="btn-accent btn-sm">{{ __('returns.submit') }}</button>
            </form>
        @elseif ($returns->isNotEmpty() && $left->isEmpty())
            <p class="text-sm text-primary-800/60">{{ __('returns.all_returned') }}</p>
        @endif
    </div>
</section>
