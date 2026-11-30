@extends('layouts.admin', ['title' => __('admin.products.index.title')])

@section('content')
@php
    $productDeleteActionTemplate = route('admin.products.destroy', ['locale' => app()->getLocale(), 'product' => '__PRODUCT__']);

    $totalProducts = \App\Models\Product::count();
    $activeProducts = \App\Models\Product::where('is_active', true)->count();
    $lowStockThreshold ??= 5;
    $lowStockProducts = \App\Models\Product::where('stock', '<', $lowStockThreshold)->count();
    $stockFilters = [
        'in_stock' => __('admin_catalog.products.in_stock'),
        'low' => __('admin_catalog.products.stock_low'),
        'out' => __('admin.products.stock.out_of_stock'),
    ];

    $hasFilters = collect(request()->only(['q', 'category', 'status', 'stock', 'price_min', 'price_max', 'sort']))->filter(fn ($v) => $v !== null && $v !== '')->isNotEmpty();
    $sorts = [
        'newest' => __('admin_catalog.products.sort_newest'),
        'price_asc' => __('admin_catalog.products.sort_price_asc'),
        'price_desc' => __('admin_catalog.products.sort_price_desc'),
        'name' => __('admin_catalog.products.sort_name'),
    ];
@endphp

<div x-data="{
    deleteModalOpen: false,
    deleteProductId: null,
    deleteProductName: ''
}" @keydown.escape="deleteModalOpen = false" class="admin-page">

    {{-- Header --}}
    <div class="admin-header">
        <div>
            <h1 class="admin-title">{{ __('admin.products.index.title') }}</h1>
            <p class="admin-subtitle">{{ __('admin_catalog.products.summary', ['total' => $totalProducts, 'active' => $activeProducts]) }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ r('admin.products-excel.index') }}" class="btn-secondary btn-sm">
                @include('admin.partials.icon', ['name' => 'table-cells', 'class' => 'h-4 w-4'])
                {{ __('product_import.button') }}
            </a>
            <a href="{{ r('admin.products.create') }}" class="btn-accent btn-sm">
                @include('admin.partials.icon', ['name' => 'plus', 'class' => 'h-4 w-4'])
                {{ __('admin.products.actions.add_new') }}
            </a>
        </div>
    </div>

    {{-- KPIs + Excel entry point --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4" data-reveal="up" data-reveal-stagger="60">
        <div class="stat-card">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="stat-label">{{ __('admin.products.index.stats.total_products') }}</p>
                    <p class="stat-value">{{ $totalProducts }}</p>
                    <p class="admin-help">{{ __('admin.products.index.stats.in_catalog') }}</p>
                </div>
                <span class="stat-icon">@include('admin.partials.icon', ['name' => 'archive-box'])</span>
            </div>
        </div>
        <div class="stat-card">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="stat-label">{{ __('admin.products.index.stats.active_products') }}</p>
                    <p class="stat-value">{{ $activeProducts }}</p>
                    <p class="admin-help">{{ __('admin.products.index.stats.published') }}</p>
                </div>
                <span class="stat-icon">@include('admin.partials.icon', ['name' => 'eye'])</span>
            </div>
        </div>
        <div class="stat-card">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="stat-label">{{ __('admin.products.index.stats.low_stock') }}</p>
                    <p class="stat-value {{ $lowStockProducts > 0 ? 'text-amber-700' : '' }}">{{ $lowStockProducts }}</p>
                    <p class="admin-help">{{ __('admin.products.index.stats.need_reorder') }}</p>
                </div>
                <span class="stat-icon {{ $lowStockProducts > 0 ? 'bg-amber-50 text-amber-700' : '' }}">@include('admin.partials.icon', ['name' => 'exclamation-triangle'])</span>
            </div>
        </div>
        <a href="{{ r('admin.products-excel.index') }}" class="group relative flex flex-col justify-between gap-3 overflow-hidden rounded-2xl bg-primary-900 p-5 text-primary-50 shadow-soft transition duration-300 hover:-translate-y-0.5 hover:shadow-lift">
            <div class="flex items-start justify-between gap-3">
                <p class="font-semibold">{{ __('admin_catalog.products.excel_title') }}</p>
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white/10 text-oud-300">@include('admin.partials.icon', ['name' => 'table-cells'])</span>
            </div>
            <p class="text-xs leading-relaxed text-primary-50/70">{{ __('admin_catalog.products.excel_text') }}</p>
            <span class="inline-flex items-center gap-1.5 text-sm font-semibold text-oud-300">
                {{ __('product_import.button') }}
                <span class="inline-block transition group-hover:translate-x-0.5 rtl:rotate-180 rtl:group-hover:-translate-x-0.5" aria-hidden="true">→</span>
            </span>
        </a>
    </div>

    {{-- Toolbar: search, filters, sort --}}
    <form method="GET" class="admin-toolbar md:flex-col md:items-stretch 2xl:flex-row 2xl:items-center" role="search">
        <div class="relative min-w-0 flex-1">
            <label for="q" class="sr-only">{{ __('admin.products.index.filters.search') }}</label>
            <span class="pointer-events-none absolute inset-y-0 start-3 flex items-center text-primary-800/40">@include('admin.partials.icon', ['name' => 'search', 'class' => 'h-4 w-4'])</span>
            <input type="search" id="q" name="q" value="{{ request('q') }}"
                   placeholder="{{ __('admin.products.index.filters.search_placeholder') }}"
                   class="admin-input ps-9">
        </div>

        <div class="grid grid-cols-2 gap-3 sm:flex sm:flex-wrap sm:items-center">
            <div>
                <label for="category" class="sr-only">{{ __('admin.products.index.filters.category') }}</label>
                <select id="category" name="category" class="admin-input sm:w-44">
                    <option value="">{{ __('admin.products.index.filters.all_categories') }}</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->slug }}" @selected(request('category') === $cat->slug)>{{ $cat->display_name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="status" class="sr-only">{{ __('admin.products.index.filters.status') }}</label>
                <select id="status" name="status" class="admin-input sm:w-36">
                    <option value="">{{ __('admin.products.index.filters.all_products') }}</option>
                    <option value="active" @selected(request('status') === 'active')>{{ __('admin.products.status.active') }}</option>
                    <option value="inactive" @selected(request('status') === 'inactive')>{{ __('admin.products.status.inactive') }}</option>
                </select>
            </div>
            <div>
                <label for="stock" class="sr-only">{{ __('admin_catalog.products.stock_filter') }}</label>
                <select id="stock" name="stock" class="admin-input sm:w-40">
                    <option value="">{{ __('admin_catalog.products.stock_all') }}</option>
                    @foreach ($stockFilters as $value => $label)
                        <option value="{{ $value }}" @selected(request('stock') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-span-2 sm:col-span-1">
                <label for="sort" class="sr-only">{{ __('admin_catalog.products.sort') }}</label>
                <select id="sort" name="sort" class="admin-input sm:w-44">
                    @foreach ($sorts as $value => $label)
                        <option value="{{ $value }}" @selected(request('sort', 'newest') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-span-2 flex items-center gap-2">
                <label for="price_min" class="sr-only">{{ __('admin.products.index.filters.min_price') }}</label>
                <input type="number" id="price_min" name="price_min" value="{{ request('price_min') }}" step="0.01" min="0"
                       placeholder="{{ __('admin.products.index.filters.min_price_placeholder') }}"
                       title="{{ __('admin.products.index.filters.min_price') }}" class="admin-input min-w-0 sm:w-24">
                <span class="text-primary-800/30" aria-hidden="true">–</span>
                <label for="price_max" class="sr-only">{{ __('admin.products.index.filters.max_price') }}</label>
                <input type="number" id="price_max" name="price_max" value="{{ request('price_max') }}" step="0.01" min="0"
                       placeholder="{{ __('admin.products.index.filters.max_price_placeholder') }}"
                       title="{{ __('admin.products.index.filters.max_price') }}" class="admin-input min-w-0 sm:w-24">
            </div>
            <div class="col-span-2 flex items-center gap-2">
            <button type="submit" class="btn-primary btn-sm flex-1 sm:flex-none">{{ __('admin_catalog.products.apply') }}</button>
            @if ($hasFilters)
                <a href="{{ r('admin.products.index') }}" class="icon-btn" title="{{ __('admin_catalog.products.clear') }}" aria-label="{{ __('admin_catalog.products.clear') }}">
                    @include('admin.partials.icon', ['name' => 'x-mark', 'class' => 'h-4 w-4'])
                </a>
            @endif
            </div>
        </div>
    </form>

    {{-- Table --}}
    <div class="admin-card overflow-hidden">
        @if($products->count() > 0)
            <div class="admin-card-header">
                <p class="text-sm text-primary-800/60">{{ trans_choice('admin_catalog.products.results', $products->total(), ['count' => $products->total()]) }}</p>
            </div>
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>{{ __('admin.products.table.name') }}</th>
                            <th>{{ __('admin.products.table.price') }}</th>
                            <th>{{ __('admin.products.table.stock') }}</th>
                            <th>{{ __('admin.products.table.status') }}</th>
                            <th class="hidden lg:table-cell">{{ __('admin.products.table.created') }}</th>
                            <th class="text-end"><span class="sr-only">{{ __('admin.products.table.actions') }}</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($products as $product)
                            <tr>
                                <td>
                                    <div class="flex min-w-[14rem] items-center gap-3">
                                        <img src="{{ $product->primaryImageUrl() }}" alt="" loading="lazy"
                                             class="h-12 w-12 shrink-0 rounded-xl border border-primary-800/[0.06] bg-sand-100 object-cover"
                                             onerror="this.src='{{ asset(\App\Models\Product::FALLBACK_IMAGE) }}'">
                                        <div class="min-w-0">
                                            <a href="{{ route('admin.products.edit', ['locale' => app()->getLocale(), 'product' => $product]) }}"
                                               class="block truncate font-medium text-primary-800 hover:text-accent-500">{{ $product->name }}</a>
                                            <p class="mt-0.5 truncate text-xs text-primary-800/50">
                                                {{ $product->category->display_name ?? '—' }}
                                                <span class="text-primary-800/30" aria-hidden="true">·</span>
                                                <span dir="ltr">#{{ str_pad($product->id, 5, '0', STR_PAD_LEFT) }}</span>
                                            </p>
                                        </div>
                                    </div>
                                </td>
                                <td class="whitespace-nowrap">
                                    @if($product->saleIsRunning())
                                        <div class="flex items-center gap-2">
                                            <span class="font-semibold text-accent-600">{{ money($product->currentPrice()) }}</span>
                                            <span class="pill pill-accent">{{ __('admin.sale.badge') }}</span>
                                        </div>
                                        <del class="text-xs text-primary-800/40">{{ money($product->price) }}</del>
                                    @else
                                        <span class="font-semibold">{{ money($product->price) }}</span>
                                        @if($product->saleIsScheduled())
                                            <span class="mt-0.5 block text-xs text-amber-700">{{ __('admin.sale.status_scheduled', ['date' => $product->saleFirstDay()->translatedFormat('j M')]) }}</span>
                                        @endif
                                    @endif
                                </td>
                                <td class="whitespace-nowrap">
                                    @if($product->stock <= 0)
                                        <span class="pill pill-danger">{{ __('admin.products.stock.out_of_stock') }}</span>
                                    @elseif($product->stock < $lowStockThreshold)
                                        <span class="pill pill-warning" title="{{ __('admin_catalog.products.low_stock_hint') }}">{{ __('admin.products.stock.left', ['count' => $product->stock]) }}</span>
                                    @else
                                        <span class="pill pill-success">{{ __('admin_catalog.products.in_stock') }}</span>
                                        <span class="mt-1 block text-xs text-primary-800/50">{{ __('admin.products.stock.units', ['count' => $product->stock]) }}</span>
                                    @endif
                                    @if(($product->waiting_count ?? 0) > 0)
                                        <span class="mt-1 flex items-center gap-1 text-xs font-medium text-oud-600">
                                            @include('admin.partials.icon', ['name' => 'bell', 'class' => 'h-3.5 w-3.5'])
                                            {{ trans_choice('admin.stock_alerts.waiting', $product->waiting_count, ['count' => $product->waiting_count]) }}
                                        </span>
                                    @endif
                                </td>
                                <td>
                                    @if($product->is_active)
                                        <span class="pill pill-success">{{ __('admin.products.status.active') }}</span>
                                    @else
                                        <span class="pill pill-neutral">{{ __('admin.products.status.inactive') }}</span>
                                    @endif
                                </td>
                                <td class="hidden whitespace-nowrap text-primary-800/60 lg:table-cell">{{ $product->created_at->translatedFormat('j M Y') }}</td>
                                <td class="text-end">
                                    <div class="flex items-center justify-end gap-0.5">
                                        <a href="{{ route('admin.products.edit', ['locale' => app()->getLocale(), 'product' => $product]) }}"
                                           class="icon-btn" title="{{ __('admin.products.actions.edit') }}" aria-label="{{ __('admin.products.actions.edit') }}: {{ $product->name }}">
                                            @include('admin.partials.icon', ['name' => 'pencil', 'class' => 'h-4 w-4'])
                                        </a>
                                        <a href="{{ route('admin.products.show', ['locale' => app()->getLocale(), 'product' => $product]) }}"
                                           class="icon-btn" title="{{ __('admin_catalog.products.details') }}" aria-label="{{ __('admin_catalog.products.details') }}: {{ $product->name }}">
                                            @include('admin.partials.icon', ['name' => 'eye', 'class' => 'h-4 w-4'])
                                        </a>
                                        <a href="{{ route('products.show', ['locale' => app()->getLocale(), 'product' => $product]) }}" target="_blank" rel="noopener"
                                           class="icon-btn" title="{{ __('admin_catalog.products.view_in_shop') }}" aria-label="{{ __('admin_catalog.products.view_in_shop') }}: {{ $product->name }}">
                                            @include('admin.partials.icon', ['name' => 'external', 'class' => 'h-4 w-4'])
                                        </a>
                                        <button type="button"
                                                @click="deleteModalOpen = true; deleteProductId = '{{ $product->id }}'; deleteProductName = @js($product->name)"
                                                class="icon-btn-danger" title="{{ __('admin.products.actions.delete') }}" aria-label="{{ __('admin.products.actions.delete') }}: {{ $product->name }}">
                                            @include('admin.partials.icon', ['name' => 'trash', 'class' => 'h-4 w-4'])
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($products->hasPages())
                <div class="border-t border-primary-800/[0.06] px-5 py-4">
                    {{ $products->links() }}
                </div>
            @endif
        @elseif ($hasFilters)
            <div class="empty-state">
                <span class="stat-icon h-12 w-12">@include('admin.partials.icon', ['name' => 'search', 'class' => 'h-6 w-6'])</span>
                <p class="text-base font-semibold text-primary-800">{{ __('admin_catalog.products.no_match_title') }}</p>
                <p class="max-w-sm text-sm">{{ __('admin_catalog.products.no_match_text') }}</p>
                <a href="{{ r('admin.products.index') }}" class="btn-secondary btn-sm mt-2">{{ __('admin_catalog.products.clear') }}</a>
            </div>
        @else
            <div class="empty-state">
                <span class="stat-icon h-12 w-12">@include('admin.partials.icon', ['name' => 'archive-box', 'class' => 'h-6 w-6'])</span>
                <p class="text-base font-semibold text-primary-800">{{ __('admin_catalog.products.first_title') }}</p>
                <p class="max-w-sm text-sm">{{ __('admin_catalog.products.first_text') }}</p>
                <div class="mt-2 flex flex-wrap justify-center gap-2">
                    <a href="{{ r('admin.products.create') }}" class="btn-accent btn-sm">
                        @include('admin.partials.icon', ['name' => 'plus', 'class' => 'h-4 w-4'])
                        {{ __('admin.products.actions.add_new') }}
                    </a>
                    <a href="{{ r('admin.products-excel.index') }}" class="btn-secondary btn-sm">{{ __('product_import.button') }}</a>
                </div>
            </div>
        @endif
    </div>

    {{-- Delete confirmation --}}
    <div x-show="deleteModalOpen"
         @click.self="deleteModalOpen = false"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 flex items-center justify-center bg-primary-900/40 p-4 backdrop-blur-sm"
         style="display: none;">
        <div @click.stop
             role="dialog" aria-modal="true" aria-labelledby="delete-product-title"
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="transition ease-in duration-200"
             x-transition:leave-start="opacity-100 scale-100"
             x-transition:leave-end="opacity-0 scale-95"
             class="admin-card w-full max-w-md space-y-5 p-6">
            <div class="flex items-start gap-4">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-red-50 text-red-600">@include('admin.partials.icon', ['name' => 'trash'])</span>
                <div class="space-y-2">
                    <h3 id="delete-product-title" class="text-lg font-semibold text-primary-800">{{ __('admin.products.delete_modal.title') }}</h3>
                    <p class="text-sm text-primary-800/70">
                        {{ __('admin.products.delete_modal.message') }} <span class="font-semibold text-primary-800" x-text="deleteProductName"></span>?
                    </p>
                    <p class="text-xs text-primary-800/50">{{ __('admin.products.delete_modal.orders_note') }}</p>
                </div>
            </div>

            <div class="flex items-center justify-end gap-2">
                <button type="button" @click="deleteModalOpen = false" class="btn-ghost btn-sm">
                    {{ __('admin.products.actions.cancel') }}
                </button>
                <form :action="'{{ $productDeleteActionTemplate }}'.replace('__PRODUCT__', deleteProductId)"
                      method="POST"
                      style="display: none;"
                      @keydown.enter.window="if (deleteModalOpen) this.submit()"
                      id="deleteProductForm">
                    @csrf
                    @method('DELETE')
                </form>
                <button type="button"
                        @click="document.getElementById('deleteProductForm').submit(); deleteModalOpen = false;"
                        class="btn-danger btn-sm">
                    {{ __('admin.products.actions.confirm_delete') }}
                </button>
            </div>
        </div>
    </div>
</div>
@endsection
