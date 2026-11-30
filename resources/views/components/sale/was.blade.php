@props(['amount'])
{{-- The regular price, crossed out next to a reduced price. --}}
<del {{ $attributes->merge(['class' => 'font-normal text-primary-800/45 decoration-primary-800/40']) }}><span class="sr-only">{{ __('shop.sale.was') }}: </span>{{ $amount }}</del>
