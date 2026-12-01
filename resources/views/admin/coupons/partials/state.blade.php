{{-- Status pill + validity period of a coupon. Expects $coupon. --}}
@php
    $state = $coupon->state();
    $tone = ['active' => 'pill-success', 'scheduled' => 'pill-info', 'expired' => 'pill-warning', 'off' => 'pill-neutral'][$state];
    $label = ['active' => __('coupons.admin.on'), 'scheduled' => __('coupons.admin.scheduled'), 'expired' => __('coupons.admin.expired'), 'off' => __('coupons.admin.off')][$state];
    $format = fn ($date) => $date->locale(app()->getLocale())->isoFormat('D MMM YYYY');
@endphp
<span class="pill {{ $tone }}">{{ $label }}</span>
@if ($coupon->starts_on || $coupon->ends_on)
    <p class="mt-1 whitespace-nowrap text-[11px] text-primary-800/55">
        @if ($coupon->starts_on && $coupon->ends_on)
            {{ $format($coupon->starts_on) }} – {{ $format($coupon->ends_on) }}
        @elseif ($coupon->starts_on)
            {{ __('coupons.admin.from_date', ['date' => $format($coupon->starts_on)]) }}
        @else
            {{ __('coupons.admin.until_date', ['date' => $format($coupon->ends_on)]) }}
        @endif
    </p>
@endif
