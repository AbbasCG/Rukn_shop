{{-- Back from Mollie without a confirmed payment: processing, failed, or expired. --}}
@php
    $state = $pending ? 'pending' : ($order->status === 'cancelled' ? 'expired' : 'failed');
@endphp
@if($pending)
    @push('structured-data')
        {{-- The bank is still confirming: look again in a few seconds. --}}
        <meta http-equiv="refresh" content="5">
    @endpush
@endif
<x-app-layout :title="__('checkout.payment.' . $state . '_title')" :noindex="true">
    <section class="relative overflow-hidden">
        <div class="pattern-star absolute inset-0 opacity-50 [mask-image:radial-gradient(ellipse_at_top,#000,transparent_70%)]" aria-hidden="true"></div>

        <div class="container-x relative section-tight">
            <div class="mx-auto max-w-lg text-center" @if($pending) role="status" aria-live="polite" @endif>
                <div class="mx-auto flex h-24 w-24 items-center justify-center rounded-full bg-white shadow-lift">
                    @if($state === 'pending')
                        <svg class="h-14 w-14 animate-spin [animation-duration:1.4s] motion-reduce:animate-none" viewBox="0 0 64 64" fill="none" aria-hidden="true">
                            <circle cx="32" cy="32" r="26" stroke="#E9DFCF" stroke-width="4" />
                            <path d="M32 6a26 26 0 0126 26" stroke="#CDA66B" stroke-width="4" stroke-linecap="round" />
                        </svg>
                    @elseif($state === 'failed')
                        <span class="flex h-14 w-14 items-center justify-center rounded-full bg-rose-50 text-rose-700">
                            <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </span>
                    @else
                        <span class="flex h-14 w-14 items-center justify-center rounded-full bg-neutral-100 text-neutral-600">
                            <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke-width="1.8" /><path stroke-linecap="round" stroke-width="1.8" d="M12 7v5l3 2"/></svg>
                        </span>
                    @endif
                </div>

                <h1 class="display-md mt-8">{{ __('checkout.payment.' . $state . '_title') }}</h1>
                <p class="lead mt-4">{{ __('checkout.payment.' . $state . '_text') }}</p>

                <div class="card mx-auto mt-8 flex max-w-sm items-center justify-between gap-4 px-6 py-4 text-sm">
                    <span class="text-primary-800/60">{{ rtrim(__('orders.confirmation.order_number'), ' #') }} <span class="font-semibold text-primary-800" dir="ltr">#{{ $order->number }}</span></span>
                    <span class="font-heading text-lg text-primary-800">{{ money($order->total) }}</span>
                </div>

                <div class="mt-8 flex flex-col items-center justify-center gap-3 sm:flex-row">
                    @if($canRetry)
                        <form method="POST" action="{{ r('payments.retry', ['order' => $order->id, 'token' => $order->access_token]) }}" class="w-full sm:w-auto"
                              x-data="{ sending: false }" @submit="sending = true">
                            @csrf
                            <button type="submit" class="btn-accent btn-lg btn-shine w-full" :disabled="sending">{{ __('checkout.payment.retry') }}</button>
                        </form>
                    @endif
                    @unless($pending)
                        <a href="{{ r('products.index') }}" class="btn-secondary btn-lg w-full sm:w-auto">{{ __('checkout.payment.back_to_shop') }}</a>
                    @endunless
                </div>

                @unless($pending)
                    <p class="mt-8 text-sm text-primary-800/60">
                        {{ __('orders.help.title') }}
                        <a href="{{ r('contact') }}" class="font-semibold text-primary-800 underline underline-offset-2 hover:text-accent-500">{{ __('orders.help.button') }}</a>
                    </p>
                @endunless
            </div>
        </div>
    </section>
</x-app-layout>
