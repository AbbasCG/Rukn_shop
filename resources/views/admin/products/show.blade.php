@extends('layouts.admin', ['title' => __('admin.products.show.title')])

@section('content')
@php
    $variantCount = $product->variants()->count();
    $waitingCount = $product->stockNotifications()->whereNull('notified_at')->count();
    $shopUrl = route('products.show', ['locale' => app()->getLocale(), 'product' => $product]);
@endphp
<div x-data="{ deleteModalOpen: false }" @keydown.escape="deleteModalOpen = false" class="admin-page">
    <a href="{{ r('admin.products.index') }}" class="inline-flex items-center gap-1.5 text-sm text-primary-800/60 hover:text-primary-800">
        @include('admin.partials.icon', ['name' => 'arrow-left', 'class' => 'h-4 w-4 rtl:rotate-180'])
        {{ __('admin_catalog.back_to_products') }}
    </a>

    {{-- Summary header --}}
    <section class="admin-card overflow-hidden">
        <div class="flex flex-col gap-6 p-5 sm:flex-row sm:items-start">
            <img src="{{ $product->primaryImageUrl() }}" alt="{{ $product->name }}"
                 class="aspect-square w-full shrink-0 rounded-2xl border border-primary-800/[0.06] bg-sand-100 object-cover sm:w-40"
                 onerror="this.src='{{ asset(\App\Models\Product::FALLBACK_IMAGE) }}'">
            <div class="min-w-0 flex-1 space-y-3">
                <div class="flex flex-wrap items-center gap-2">
                    @if ($product->is_active)
                        <span class="pill pill-success">{{ __('admin.products.status.active') }}</span>
                    @else
                        <span class="pill pill-neutral">{{ __('admin.products.status.hidden') }}</span>
                    @endif
                    @if ($product->saleIsRunning())
                        <span class="pill pill-accent">{{ __('admin.sale.badge') }}</span>
                    @endif
                    <span class="text-xs text-primary-800/50">{{ $product->category->display_name ?? '—' }}</span>
                </div>
                <h1 class="admin-title">{{ $product->name }}</h1>
                @if ($product->short_description)
                    <p class="max-w-2xl text-sm leading-relaxed text-primary-800/70">{{ $product->short_description }}</p>
                @endif
                <p class="flex min-w-0 items-center gap-1.5 text-xs text-primary-800/50">
                    @include('admin.partials.icon', ['name' => 'link', 'class' => 'h-3.5 w-3.5 shrink-0'])
                    <a href="{{ $shopUrl }}" target="_blank" rel="noopener" dir="ltr" class="truncate font-mono hover:text-accent-600">{{ $shopUrl }}</a>
                </p>
            </div>
            <div class="flex shrink-0 flex-wrap items-center gap-2 sm:flex-col sm:items-stretch">
                <a href="{{ route('admin.products.edit', ['locale' => app()->getLocale(), 'product' => $product]) }}" class="btn-accent btn-sm">
                    @include('admin.partials.icon', ['name' => 'pencil', 'class' => 'h-4 w-4'])
                    {{ __('admin.products.actions.edit') }}
                </a>
                <a href="{{ $shopUrl }}" target="_blank" rel="noopener" class="btn-ghost btn-sm border border-primary-800/10">
                    @include('admin.partials.icon', ['name' => 'external', 'class' => 'h-4 w-4'])
                    {{ __('admin_catalog.products.view_in_shop') }}
                </a>
                <button type="button" @click="deleteModalOpen = true" class="btn-ghost btn-sm text-red-600 hover:bg-red-50">
                    @include('admin.partials.icon', ['name' => 'trash', 'class' => 'h-4 w-4'])
                    {{ __('admin.products.actions.delete') }}
                </button>
            </div>
        </div>
    </section>

    {{-- Stats --}}
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4" data-reveal="up" data-reveal-stagger="60">
        <div class="stat-card">
            <p class="stat-label">{{ __('admin.products.show.fields.price') }}</p>
            @if ($product->saleIsRunning())
                <p class="stat-value text-accent-600">{{ money($product->currentPrice()) }}</p>
                <del class="text-xs text-primary-800/40">{{ money($product->price) }}</del>
            @else
                <p class="stat-value">{{ money($product->price) }}</p>
            @endif
        </div>
        <div class="stat-card">
            <p class="stat-label">{{ __('admin.products.show.fields.stock') }}</p>
            <p class="stat-value">{{ $product->stock }}</p>
            @if ($product->stock <= 0)
                <span class="pill pill-danger mt-1">{{ __('admin.products.stock.out_of_stock') }}</span>
            @elseif ($product->stock < 5)
                <span class="pill pill-warning mt-1">{{ __('admin.products.stock.left', ['count' => $product->stock]) }}</span>
            @else
                <span class="pill pill-success mt-1">{{ __('admin_catalog.products.in_stock') }}</span>
            @endif
        </div>
        <div class="stat-card">
            <p class="stat-label">{{ __('admin_catalog.show.variants') }}</p>
            <p class="stat-value">{{ $variantCount }}</p>
            <p class="admin-help">{{ __('admin_catalog.show.images') }}: {{ $product->images->count() }}</p>
        </div>
        <div class="stat-card">
            <p class="stat-label">{{ __('admin_catalog.show.waiting') }}</p>
            <p class="stat-value {{ $waitingCount ? 'text-oud-600' : '' }}">{{ $waitingCount }}</p>
            @if ($waitingCount)
                <p class="admin-help">{{ trans_choice('admin.stock_alerts.waiting', $waitingCount, ['count' => $waitingCount]) }}</p>
            @endif
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
        <div class="min-w-0 space-y-6">
            <section class="admin-card">
                <div class="admin-card-header"><h2 class="admin-card-title">{{ __('admin.products.show.fields.long_description') }}</h2></div>
                <div class="admin-card-body">
                    @if ($product->long_description)
                        <p class="whitespace-pre-line text-sm leading-relaxed text-primary-800/80">{{ $product->long_description }}</p>
                    @else
                        <p class="text-sm text-primary-800/50">{{ __('admin_catalog.show.no_description') }}</p>
                    @endif
                </div>
            </section>

            @if ($product->images->count() > 1)
                <section class="admin-card">
                    <div class="admin-card-header"><h2 class="admin-card-title">{{ __('admin_catalog.show.images') }}</h2></div>
                    <div class="admin-card-body grid grid-cols-3 gap-3 sm:grid-cols-4 lg:grid-cols-6">
                        @foreach ($product->images as $image)
                            <img src="{{ $product->imageUrlFromPath($image->path) }}" alt="{{ __('admin.products.images.product_image_alt') }}" loading="lazy"
                                 class="aspect-square w-full rounded-xl border object-cover {{ $image->is_primary ? 'border-oud-400 ring-2 ring-oud-300/50' : 'border-primary-800/[0.06]' }}"
                                 onerror="this.src='{{ asset(\App\Models\Product::FALLBACK_IMAGE) }}'">
                        @endforeach
                    </div>
                </section>
            @endif
        </div>

        <aside class="space-y-6">
            <section class="admin-card">
                <div class="admin-card-header"><h2 class="admin-card-title">{{ __('admin_catalog.show.summary') }}</h2></div>
                <dl class="divide-y divide-primary-800/[0.05] px-5 text-sm">
                    <div class="flex justify-between gap-4 py-3">
                        <dt class="text-primary-800/55">{{ __('admin.products.show.fields.category') }}</dt>
                        <dd class="text-end font-medium">{{ $product->category->display_name ?? '—' }}</dd>
                    </div>
                    <div class="flex justify-between gap-4 py-3">
                        <dt class="text-primary-800/55">{{ __('admin.products.show.fields.status') }}</dt>
                        <dd class="text-end font-medium">{{ $product->is_active ? __('admin.products.status.active') : __('admin.products.status.hidden') }}</dd>
                    </div>
                    <div class="flex justify-between gap-4 py-3">
                        <dt class="text-primary-800/55">{{ __('admin_catalog.show.created') }}</dt>
                        <dd class="text-end">{{ $product->created_at?->translatedFormat('j M Y') }}</dd>
                    </div>
                    <div class="flex justify-between gap-4 py-3">
                        <dt class="text-primary-800/55">{{ __('admin_catalog.show.updated') }}</dt>
                        <dd class="text-end">{{ $product->updated_at?->translatedFormat('j M Y, H:i') }}</dd>
                    </div>
                </dl>
            </section>

            @if (! empty($product->specifications))
                <section class="admin-card">
                    <div class="admin-card-header"><h2 class="admin-card-title">{{ __('admin_catalog.show.specifications') }}</h2></div>
                    <dl class="divide-y divide-primary-800/[0.05] px-5 text-sm">
                        @foreach ($product->specifications as $spec)
                            <div class="flex justify-between gap-4 py-3">
                                <dt class="text-primary-800/55">{{ $spec['key'] ?? '' }}</dt>
                                <dd class="text-end">{{ $spec['value'] ?? '' }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </section>
            @endif
        </aside>
    </div>

    @include('admin.products.partials.delete-modal', ['product' => $product])
</div>
@endsection
