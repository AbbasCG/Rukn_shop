@props(['status' => null, 'orderStatus' => null, 'method' => null])
@php
    $normalizedStatus = strtolower(trim($status ?? ''));
    $normalizedOrder = strtolower(trim($orderStatus ?? ''));

    // Infer paid when order is already moving forward but payment status is missing
    $paidishOrders = ['paid', 'processing', 'shipped', 'delivered', 'complete', 'completed'];
    if ($normalizedStatus === '' && in_array($normalizedOrder, $paidishOrders, true)) {
        $normalizedStatus = 'paid';
    }
    // Default empty status to pending
    if ($normalizedStatus === '') {
        $normalizedStatus = 'pending';
    }

    // Pay on delivery: an open payment simply means "paid at the door".
    if (in_array($normalizedStatus, ['open', 'pending'], true)) {
        if ($normalizedOrder === 'cancelled') {
            $normalizedStatus = 'cancelled';      // nothing left to pay
        } elseif ($method === 'cod') {
            $normalizedStatus = 'cod';
        }
    }

    $classes = [
        'paid' => 'bg-emerald-50 text-emerald-800 ring-emerald-200',
        'open' => 'bg-amber-50 text-amber-800 ring-amber-200',
        'pending' => 'bg-amber-50 text-amber-800 ring-amber-200',
        'authorized' => 'bg-amber-50 text-amber-800 ring-amber-200',
        'cod' => 'bg-sand-100 text-primary-800 ring-oud-300',
        'failed' => 'bg-rose-50 text-rose-800 ring-rose-200',
        'expired' => 'bg-neutral-100 text-neutral-700 ring-neutral-200',
        'canceled' => 'bg-neutral-100 text-neutral-700 ring-neutral-200',
        'cancelled' => 'bg-neutral-100 text-neutral-700 ring-neutral-200',
        'refunded' => 'bg-sky-50 text-sky-800 ring-sky-200',
    ];

    $label = \Illuminate\Support\Facades\Lang::has('orders.payment_state.' . $normalizedStatus)
        ? __('orders.payment_state.' . $normalizedStatus)
        : ucfirst($normalizedStatus);
    $class = $classes[$normalizedStatus] ?? 'bg-neutral-100 text-neutral-700 ring-neutral-200';
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2 rounded-full px-4 py-1.5 text-sm font-semibold ring-1 ' . $class]) }}>
    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 7a2 2 0 012-2h14a2 2 0 012 2v10a2 2 0 01-2 2H5a2 2 0 01-2-2zM3 10h18" /></svg>
    <span><span class="sr-only">{{ __('orders.summary.payment_status') }}: </span>{{ $label }}</span>
</span>
