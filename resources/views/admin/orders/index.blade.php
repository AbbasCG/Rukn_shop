@extends('layouts.admin', ['title' => __('admin.orders.index.title')])

@section('content')
@php
    $orderStatuses = ['pending', 'processing', 'shipped', 'delivered', 'cancelled'];
    $statusLabel = function (string $status): string {
        $key = 'admin.orders.status.' . $status;
        $translated = __($key);
        return $translated !== $key ? $translated : ucfirst($status);
    };
    $paymentMethod = function (?string $method): string {
        if (! $method) {
            return '—';
        }
        $key = 'admin_sales.payment_methods.' . $method;
        return \Illuminate\Support\Facades\Lang::has($key) ? __($key) : ucfirst(str_replace('_', ' ', $method));
    };

    // Counts per status for the tabs (all orders, not just this page).
    $statusCounts = \App\Models\Order::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
    $allCount = (int) $statusCounts->sum();
    $currentStatus = in_array(request('status'), $orderStatuses, true) ? request('status') : '';
    $filterQuery = array_filter(request()->only(['q', 'from', 'to']), 'filled');
    $hasFilters = $filterQuery !== [] || $currentStatus !== '';
@endphp

<div class="admin-page">
    {{-- Header: count + export --}}
    <div class="admin-header">
        <div>
            <h1 class="admin-title">{{ __('admin.orders.index.title') }}</h1>
            <p class="admin-subtitle">
                {{ __('admin.orders.index.subtitle') }}
                <span class="mx-1 text-primary-800/30" aria-hidden="true">·</span>
                @if ($hasFilters)
                    {{ __('admin_sales.orders.filtered_summary', ['count' => $orders->total()]) }}
                @else
                    {{ trans_choice('admin_sales.orders.summary', $orders->total(), ['count' => $orders->total()]) }}
                @endif
            </p>
        </div>

        {{-- Excel export for the bookkeeping --}}
        <details class="group relative">
            <summary class="btn-secondary btn-sm cursor-pointer list-none [&::-webkit-details-marker]:hidden">
                @include('admin.partials.icon', ['name' => 'download', 'class' => 'h-4 w-4'])
                {{ __('invoices.export.title') }}
            </summary>
            <div class="absolute end-0 z-20 mt-2 w-[min(22rem,calc(100vw-2rem))] admin-card p-4 shadow-lift">
                <p class="admin-help mt-0 mb-3">{{ __('admin_sales.orders.export_hint') }}</p>
                <form method="GET" action="{{ r('admin.orders.export') }}" class="grid grid-cols-2 gap-3">
                    <label class="block">
                        <span class="admin-label">{{ __('invoices.export.from') }}</span>
                        <input type="date" name="from" value="{{ now()->startOfMonth()->toDateString() }}" class="admin-input">
                    </label>
                    <label class="block">
                        <span class="admin-label">{{ __('invoices.export.to') }}</span>
                        <input type="date" name="to" value="{{ now()->toDateString() }}" class="admin-input">
                    </label>
                    <label class="col-span-2 block">
                        <span class="admin-label">{{ __('invoices.export.status') }}</span>
                        <select name="status" class="admin-input">
                            <option value="all">{{ __('invoices.export.all') }}</option>
                            @foreach ($orderStatuses as $exportStatus)
                                <option value="{{ $exportStatus }}">{{ __('admin.orders.status.' . $exportStatus) }}</option>
                            @endforeach
                        </select>
                    </label>
                    <button type="submit" class="btn-accent btn-sm col-span-2">
                        @include('admin.partials.icon', ['name' => 'download', 'class' => 'h-4 w-4'])
                        {{ __('invoices.export.button') }}
                    </button>
                </form>
            </div>
        </details>
    </div>

    {{-- Status tabs with counts --}}
    <div class="-mx-4 overflow-x-auto px-4 sm:mx-0 sm:px-0">
        <nav class="segmented" aria-label="{{ __('admin_sales.orders.status_tabs') }}">
            <a href="{{ r('admin.orders.index', $filterQuery) }}" @if ($currentStatus === '') aria-current="page" @endif class="inline-flex items-center gap-1.5 whitespace-nowrap">
                {{ __('admin_sales.orders.all') }}
                <span class="text-xs tabular-nums text-primary-800/40">{{ $allCount }}</span>
            </a>
            @foreach ($orderStatuses as $tab)
                <a href="{{ r('admin.orders.index', $filterQuery + ['status' => $tab]) }}" @if ($currentStatus === $tab) aria-current="page" @endif class="inline-flex items-center gap-1.5 whitespace-nowrap">
                    {{ $statusLabel($tab) }}
                    <span class="text-xs tabular-nums text-primary-800/40">{{ (int) ($statusCounts[$tab] ?? 0) }}</span>
                </a>
            @endforeach
        </nav>
    </div>

    {{-- Search + date filter --}}
    <form method="GET" action="{{ r('admin.orders.index') }}" class="admin-toolbar md:items-end" role="search" aria-label="{{ __('admin_sales.orders.search_label') }}">
        @if ($currentStatus !== '')
            <input type="hidden" name="status" value="{{ $currentStatus }}">
        @endif
        <div class="min-w-0 flex-1">
            <label for="q" class="admin-label">{{ __('admin.orders.index.filters.search') }}</label>
            <div class="relative">
                <span class="pointer-events-none absolute inset-y-0 start-3 flex items-center text-primary-800/40">
                    @include('admin.partials.icon', ['name' => 'search', 'class' => 'h-4 w-4'])
                </span>
                <input type="search" id="q" name="q" value="{{ request('q') }}"
                       placeholder="{{ __('admin.orders.index.filters.search_placeholder') }}"
                       class="admin-input ps-9">
            </div>
        </div>
        <fieldset class="grid grid-cols-2 gap-3 md:w-80">
            <legend class="sr-only">{{ __('admin_sales.orders.date_range') }}</legend>
            <div>
                <label for="from" class="admin-label">{{ __('admin.orders.index.filters.from') }}</label>
                <input type="date" id="from" name="from" value="{{ request('from') }}" class="admin-input">
            </div>
            <div>
                <label for="to" class="admin-label">{{ __('admin.orders.index.filters.to') }}</label>
                <input type="date" id="to" name="to" value="{{ request('to') }}" class="admin-input">
            </div>
        </fieldset>
        <div class="flex gap-2">
            <button type="submit" class="btn-primary btn-sm flex-1 md:flex-none">{{ __('admin.orders.actions.search') }}</button>
            @if ($hasFilters)
                <a href="{{ r('admin.orders.index') }}" class="btn-ghost btn-sm">{{ __('admin.orders.actions.reset') }}</a>
            @endif
        </div>
    </form>

    @error('to')
        <p class="text-sm text-red-600">{{ $message }}</p>
    @enderror

    <section class="admin-card overflow-hidden">
        @if ($orders->count() > 0)
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th scope="col">{{ __('admin.orders.table.order_number') }}</th>
                            <th scope="col">{{ __('admin.orders.table.customer') }}</th>
                            <th scope="col">{{ __('admin.orders.table.date') }}</th>
                            <th scope="col">{{ __('admin_sales.orders.items') }}</th>
                            <th scope="col" class="!text-end">{{ __('admin.orders.table.total') }}</th>
                            <th scope="col">{{ __('admin.orders.table.payment') }}</th>
                            <th scope="col">{{ __('admin.orders.table.status') }}</th>
                            <th scope="col" class="!text-end"><span class="sr-only">{{ __('admin.orders.table.actions') }}</span></th>
                        </tr>
                    </thead>
                    @foreach ($orders as $order)
                        @php
                            $lineSubtotal = $order->orderItems->sum(fn ($item) => $item->price * $item->quantity);
                            $orderTotal = $order->total !== null ? (float) $order->total : $lineSubtotal;
                            $itemCount = (int) $order->orderItems->sum('quantity');
                            $firstItem = $order->orderItems->first();
                        @endphp
                        <tbody x-data="{ open: false }" class="border-t border-primary-800/[0.05] first-of-type:border-t-0">
                            <tr :class="open && 'bg-sand-50/70'">
                                <td class="whitespace-nowrap">
                                    <a href="{{ r('admin.orders.show', $order) }}" class="font-semibold text-primary-800 hover:text-accent-500">#{{ str_pad($order->id, 6, '0', STR_PAD_LEFT) }}</a>
                                </td>
                                <td class="min-w-[12rem]">
                                    <div class="flex items-center gap-1.5">
                                        <span class="font-medium"><bdi>{{ $order->name ?? $order->user?->name ?? __('admin.orders.labels.guest') }}</bdi></span>
                                        @if ($order->isGuest())
                                            <span class="rounded-md bg-sand-100 px-1.5 py-0.5 text-[10px] font-semibold text-primary-800/60">{{ __('admin.orders.labels.guest') }}</span>
                                        @endif
                                    </div>
                                    <p class="text-xs text-primary-800/50">{{ $order->email ?? $order->user?->email ?? __('admin.orders.labels.not_available') }}</p>
                                </td>
                                <td class="whitespace-nowrap text-primary-800/70">
                                    <time datetime="{{ $order->created_at->toIso8601String() }}" title="{{ $order->created_at->translatedFormat('d M Y H:i') }}">{{ $order->created_at->translatedFormat('M d, Y') }}</time>
                                </td>
                                <td class="min-w-[10rem] max-w-[16rem]">
                                    <p class="truncate text-primary-800/80"><bdi>{{ $firstItem?->display_name ?? '—' }}</bdi></p>
                                    <p class="text-xs text-primary-800/50">
                                        {{ trans_choice('admin_sales.orders.items_count', max($itemCount, 1), ['count' => $itemCount]) }}
                                        @if ($order->orderItems->count() > 1)
                                            · {{ __('admin_sales.orders.more_items', ['count' => $order->orderItems->count() - 1]) }}
                                        @endif
                                    </p>
                                </td>
                                <td class="whitespace-nowrap text-end font-semibold tabular-nums">{{ money($orderTotal) }}</td>
                                <td>
                                    @include('admin.orders.partials.payment-pill', ['order' => $order])
                                    @if ($order->payment_method !== 'cod')
                                        <p class="mt-1 text-xs text-primary-800/50">{{ $paymentMethod($order->payment_method) }}</p>
                                    @endif
                                </td>
                                <td>@include('admin.orders.partials.status-pill', ['status' => $order->status])</td>
                                <td class="whitespace-nowrap text-end">
                                    <div class="inline-flex items-center gap-1">
                                        <button type="button" class="icon-btn" @click="open = !open" :aria-expanded="open.toString()"
                                                aria-controls="order-quick-{{ $order->id }}"
                                                :title="open ? @js(__('admin_sales.orders.close_quick_view')) : @js(__('admin_sales.orders.quick_view'))"
                                                title="{{ __('admin_sales.orders.quick_view') }}">
                                            <span class="sr-only">{{ __('admin_sales.orders.quick_view') }}</span>
                                            @include('admin.partials.icon', ['name' => 'eye', 'class' => 'h-4 w-4'])
                                        </button>
                                        <a href="{{ r('admin.orders.show', $order) }}" class="inline-flex h-9 items-center gap-1 rounded-xl px-3 text-xs font-semibold text-primary-800 transition hover:bg-primary-800/5">
                                            {{ __('admin.orders.actions.view') }}
                                            <svg class="h-3.5 w-3.5 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m9 5 7 7-7 7" /></svg>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            {{-- Quick view: items, address and a quick status change --}}
                            <tr id="order-quick-{{ $order->id }}" x-show="open" x-cloak x-transition.opacity class="!bg-sand-50/70 hover:!bg-sand-50/70">
                                <td colspan="8" class="!border-t-0 !pt-0">
                                    <div class="grid gap-4 rounded-xl border border-primary-800/[0.06] bg-white p-4 md:grid-cols-[1fr_auto]">
                                        <div class="grid gap-4 sm:grid-cols-2">
                                            <ul class="space-y-2">
                                                @foreach ($order->orderItems as $item)
                                                    <li class="flex items-center gap-3">
                                                        <img src="{{ optional($item->product)->primaryImageUrl() ?? asset(\App\Models\Product::FALLBACK_IMAGE) }}"
                                                             alt="" loading="lazy" width="40" height="40"
                                                             class="h-10 w-10 shrink-0 rounded-lg border border-primary-800/[0.06] object-cover"
                                                             onerror="this.src='{{ asset(\App\Models\Product::FALLBACK_IMAGE) }}'">
                                                        <div class="min-w-0">
                                                            <p class="truncate text-sm font-medium"><bdi>{{ $item->display_name }}</bdi></p>
                                                            <p class="text-xs text-primary-800/50">
                                                                @if ($item->variant_label)<bdi>{{ $item->variant_label }}</bdi> · @endif
                                                                {{ $item->quantity }} × {{ money($item->price) }}
                                                            </p>
                                                        </div>
                                                    </li>
                                                @endforeach
                                            </ul>
                                            <div class="text-sm">
                                                <p class="text-xs font-medium text-primary-800/50">{{ __('admin_sales.orders.ship_to') }}</p>
                                                <p class="mt-1 text-primary-800/80">
                                                    {{ $order->shipping_address ?? $order->address_line1 ?? __('admin.orders.labels.not_specified') }}
                                                    @if (!empty($order->address_line2))<br>{{ $order->address_line2 }}@endif
                                                    @if (!empty($order->city) || !empty($order->postal_code) || !empty($order->country))
                                                        <br>{{ trim(($order->postal_code ?? '') . ' ' . ($order->city ?? '')) }}{{ !empty($order->country) ? ', ' . $order->country : '' }}
                                                    @endif
                                                </p>
                                                @if ($order->phone)
                                                    <p class="mt-2 text-xs text-primary-800/60" dir="ltr">{{ $order->phone }}</p>
                                                @endif
                                            </div>
                                        </div>
                                        <form action="{{ r('admin.orders.update', $order) }}" method="POST" class="flex flex-col gap-2 md:w-56">
                                            @csrf
                                            @method('PATCH')
                                            <label for="quick-status-{{ $order->id }}" class="admin-label mb-0">{{ __('admin_sales.orders.quick_status') }}</label>
                                            <select id="quick-status-{{ $order->id }}" name="status" class="admin-input">
                                                @foreach ($orderStatuses as $status)
                                                    <option value="{{ $status }}" @selected($order->status === $status)>{{ $statusLabel($status) }}</option>
                                                @endforeach
                                            </select>
                                            <button type="submit" class="btn-primary btn-sm">{{ __('admin.orders.actions.mark_as') }}</button>
                                            <p class="admin-help mt-0">{{ __('admin_sales.orders.cancelled_hint') }}</p>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    @endforeach
                </table>
            </div>

            @if ($orders->hasPages())
                <div class="border-t border-primary-800/[0.06] px-5 py-4">
                    {{ $orders->links() }}
                </div>
            @endif
        @else
            <div class="empty-state">
                <span class="stat-icon">@include('admin.partials.icon', ['name' => 'shopping-bag', 'class' => 'h-5 w-5'])</span>
                <p class="text-base font-semibold text-primary-800">{{ __('admin.orders.empty.title') }}</p>
                <p class="text-sm">{{ __('admin.orders.empty.subtitle') }}</p>
                @if ($hasFilters)
                    <a href="{{ r('admin.orders.index') }}" class="btn-secondary btn-sm mt-2">{{ __('admin.orders.actions.clear_filters') }}</a>
                @endif
            </div>
        @endif
    </section>
</div>
@endsection
