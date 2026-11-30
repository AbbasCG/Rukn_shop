<x-app-layout :title="__('seo.orders_title')" :noindex="true">
    @php
        $statusColors = [
            'pending' => 'bg-amber-50 text-amber-800 ring-amber-200',
            'paid' => 'bg-sand-100 text-primary-800 ring-oud-300',
            'processing' => 'bg-sand-100 text-primary-800 ring-oud-300',
            'shipped' => 'bg-accent-50 text-accent-700 ring-accent-200',
            'delivered' => 'bg-emerald-50 text-emerald-800 ring-emerald-200',
            'cancelled' => 'bg-neutral-100 text-neutral-700 ring-neutral-200',
            'refunded' => 'bg-rose-50 text-rose-800 ring-rose-200',
        ];
        $locale = app()->getLocale();
        $orders->loadMissing('items.product');
    @endphp

    <section class="relative overflow-hidden">
        <div class="pattern-star absolute inset-x-0 top-0 h-64 opacity-50 [mask-image:linear-gradient(to_bottom,#000,transparent)]" aria-hidden="true"></div>

        <div class="container-x relative max-w-5xl pb-20 pt-10 md:pb-28 md:pt-14">
            <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="eyebrow">{{ __('orders.account.eyebrow') }}</p>
                    <h1 class="display-md mt-3">{{ __('orders.title') }}</h1>
                    <p class="mt-2 text-primary-800/60">{{ __('orders.subtitle') }}</p>
                </div>
                <a href="{{ r('profile.edit') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-primary-800/70 transition hover:text-primary-800">
                    <svg class="h-4 w-4 rtl:rotate-180" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" /></svg>
                    {{ __('orders.actions.back_to_profile') }}
                </a>
            </header>

            @if($orders->isEmpty())
                <div class="card relative mt-10 overflow-hidden px-6 py-16 text-center sm:px-12" data-reveal="up">
                    <div class="pattern-star absolute inset-0 opacity-40" aria-hidden="true"></div>
                    <div class="relative">
                        <div class="mx-auto flex h-20 w-20 items-center justify-center rounded-full bg-sand-100 text-oud-600">
                            <svg class="h-9 w-9" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.4" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l-1 12H6z" /></svg>
                        </div>
                        <h2 class="mt-6 font-heading text-2xl text-primary-800">{{ __('orders.empty.title') }}</h2>
                        <p class="mx-auto mt-2 max-w-md text-primary-800/60">{{ __('orders.empty.subtitle') }}</p>
                        <div class="mt-8 flex flex-col items-center justify-center gap-3 sm:flex-row">
                            <a href="{{ r('products.index') }}" class="btn-accent">{{ __('orders.empty.button') }}</a>
                            <a href="{{ r('collections') }}" class="btn-secondary">{{ __('cart.page.browse_collections') }}</a>
                        </div>
                    </div>
                </div>
            @else
                <ul class="mt-10 space-y-4" data-reveal-stagger="70">
                    @foreach($orders as $order)
                        @php
                            $statusClass = $statusColors[$order->status] ?? 'bg-neutral-100 text-neutral-700 ring-neutral-200';
                            $count = (int) $order->items->sum('quantity');
                            $thumbs = $order->items->take(3);
                            $more = max(0, $order->items->count() - 3);
                        @endphp
                        <li data-reveal="up">
                            <a href="{{ r('orders.show', $order) }}" class="card card-hover group flex flex-col gap-5 p-5 focus-visible:ring-2 focus-visible:ring-accent-400/60 sm:flex-row sm:items-center sm:p-6">
                                <div class="flex shrink-0 -space-x-3 rtl:space-x-reverse" aria-hidden="true">
                                    @forelse($thumbs as $item)
                                        <img src="{{ $item->product?->primaryImageUrl() ?? asset(\App\Models\Product::FALLBACK_IMAGE) }}" alt="" loading="lazy"
                                             class="h-16 w-14 rounded-xl bg-sand-100 object-cover ring-2 ring-white"
                                             onerror="this.src='{{ asset(\App\Models\Product::FALLBACK_IMAGE) }}'">
                                    @empty
                                        <span class="flex h-16 w-14 items-center justify-center rounded-xl bg-sand-100 text-oud-500 ring-2 ring-white">
                                            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4 8l8-4 8 4v8l-8 4-8-4zM4 8l8 4 8-4M12 12v8" /></svg>
                                        </span>
                                    @endforelse
                                    @if($more > 0)
                                        <span class="flex h-16 w-14 items-center justify-center rounded-xl bg-primary-800 text-xs font-semibold text-white ring-2 ring-white">{{ __('orders.account.more_items', ['count' => $more]) }}</span>
                                    @endif
                                </div>

                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-x-3 gap-y-2">
                                        <h2 class="font-heading text-lg text-primary-800">{{ rtrim(__('orders.table.order_number'), ' #') }} <span dir="ltr">#{{ $order->number }}</span></h2>
                                        <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold ring-1 {{ $statusClass }}">
                                            <span class="h-1.5 w-1.5 rounded-full bg-current" aria-hidden="true"></span>
                                            {{ __('orders.status.' . $order->status) }}
                                        </span>
                                    </div>
                                    <p class="mt-1.5 text-sm text-primary-800/60">
                                        {{ __('orders.account.placed_on', ['date' => $order->created_at->locale($locale)->isoFormat('D MMMM YYYY')]) }}
                                        @if($count > 0) · {{ trans_choice('cart.page.items_count', $count, ['count' => $count]) }}@endif
                                    </p>
                                </div>

                                <div class="flex items-center justify-between gap-6 border-t border-primary-800/5 pt-4 sm:border-0 sm:pt-0">
                                    <p class="text-end">
                                        <span class="block text-xs text-primary-800/50">{{ __('orders.table.total') }}</span>
                                        <span class="font-heading text-lg text-primary-800">{{ money($order->total) }}</span>
                                    </p>
                                    <span class="inline-flex items-center gap-2 text-sm font-semibold text-primary-800 transition-colors group-hover:text-accent-500">
                                        {{ __('orders.actions.view_details') }}
                                        <svg class="h-4 w-4 transition-transform duration-300 group-hover:translate-x-1 rtl:rotate-180 rtl:group-hover:-translate-x-1" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M13 6l6 6-6 6" /></svg>
                                    </span>
                                </div>
                            </a>
                        </li>
                    @endforeach
                </ul>

                <div class="mt-10">
                    {{ $orders->links() }}
                </div>
            @endif
        </div>
    </section>
</x-app-layout>
