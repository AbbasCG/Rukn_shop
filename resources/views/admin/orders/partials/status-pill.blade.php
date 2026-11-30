{{-- Order status pill. Usage: @include('admin.orders.partials.status-pill', ['status' => $order->status]) --}}
@php
    $pillStatus = strtolower((string) ($status ?? ''));
    $pillTone = [
        'pending' => 'pill-warning',
        'paid' => 'pill-success',
        'processing' => 'pill-info',
        'shipped' => 'pill-accent',
        'delivered' => 'pill-success',
        'completed' => 'pill-success',
        'cancelled' => 'pill-danger',
        'refunded' => 'pill-neutral',
    ][$pillStatus] ?? 'pill-neutral';
    $pillKey = 'admin.orders.status.' . $pillStatus;
    $pillLabel = \Illuminate\Support\Facades\Lang::has($pillKey)
        ? __($pillKey)
        : (\Illuminate\Support\Facades\Lang::has('orders.status.' . $pillStatus) ? __('orders.status.' . $pillStatus) : ucfirst($pillStatus));
@endphp
<span class="pill {{ $pillTone }} {{ $class ?? '' }}">{{ $pillLabel }}</span>
