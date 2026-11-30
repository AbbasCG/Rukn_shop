{{-- Payment state pill, same rules as <x-payment-status> in the shop. Usage: @include('admin.orders.partials.payment-pill', ['order' => $order]) --}}
@php
    $payState = strtolower(trim((string) $order->payment_status));
    $payOrder = strtolower(trim((string) $order->status));

    if ($payState === '' && in_array($payOrder, ['paid', 'processing', 'shipped', 'delivered', 'completed'], true)) {
        $payState = 'paid';
    }
    if ($payState === '') {
        $payState = 'pending';
    }
    // Pay on delivery: an open payment simply means "paid at the door".
    if (in_array($payState, ['open', 'pending'], true)) {
        if ($payOrder === 'cancelled') {
            $payState = 'cancelled';
        } elseif ($order->payment_method === 'cod') {
            $payState = 'cod';
        }
    }

    $payTone = [
        'paid' => 'pill-success',
        'open' => 'pill-warning',
        'pending' => 'pill-warning',
        'authorized' => 'pill-warning',
        'cod' => 'pill-gold',
        'failed' => 'pill-danger',
        'refunded' => 'pill-info',
    ][$payState] ?? 'pill-neutral';

    $payLabel = \Illuminate\Support\Facades\Lang::has('orders.payment_state.' . $payState)
        ? __('orders.payment_state.' . $payState)
        : ucfirst($payState);
@endphp
<span class="pill {{ $payTone }} {{ $class ?? '' }}"><span class="sr-only">{{ __('admin.orders.table.payment') }}: </span>{{ $payLabel }}</span>
