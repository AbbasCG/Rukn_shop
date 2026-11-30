@extends('layouts.admin', ['title' => __('admin.products.edit.title')])

@section('content')
<div x-data="{ deleteModalOpen: false }" @keydown.escape="deleteModalOpen = false" class="admin-page">
    <div class="admin-header">
        <div class="flex min-w-0 items-center gap-4">
            <img src="{{ $product->primaryImageUrl() }}" alt="" class="hidden h-14 w-14 shrink-0 rounded-2xl border border-primary-800/[0.06] bg-sand-100 object-cover sm:block"
                 onerror="this.src='{{ asset(\App\Models\Product::FALLBACK_IMAGE) }}'">
            <div class="min-w-0">
                <a href="{{ r('admin.products.index') }}" class="inline-flex items-center gap-1.5 text-sm text-primary-800/60 hover:text-primary-800">
                    @include('admin.partials.icon', ['name' => 'arrow-left', 'class' => 'h-4 w-4 rtl:rotate-180'])
                    {{ __('admin_catalog.back_to_products') }}
                </a>
                <div class="mt-1 flex flex-wrap items-center gap-2">
                    <h1 class="admin-title truncate">{{ $product->name }}</h1>
                    @if ($product->is_active)
                        <span class="pill pill-success">{{ __('admin.products.status.active') }}</span>
                    @else
                        <span class="pill pill-neutral">{{ __('admin.products.status.inactive') }}</span>
                    @endif
                </div>
                <p class="admin-subtitle">{{ __('admin.products.edit.subtitle') }}</p>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-1">
            <a href="{{ route('products.show', ['locale' => app()->getLocale(), 'product' => $product]) }}" target="_blank" rel="noopener"
               class="icon-btn" title="{{ __('admin_catalog.products.view_in_shop') }}" aria-label="{{ __('admin_catalog.products.view_in_shop') }}">
                @include('admin.partials.icon', ['name' => 'external', 'class' => 'h-4 w-4'])
            </a>
            <a href="{{ route('admin.products.show', ['locale' => app()->getLocale(), 'product' => $product]) }}"
               class="icon-btn" title="{{ __('admin_catalog.products.details') }}" aria-label="{{ __('admin_catalog.products.details') }}">
                @include('admin.partials.icon', ['name' => 'eye', 'class' => 'h-4 w-4'])
            </a>
            <button type="button" @click="deleteModalOpen = true"
                    class="icon-btn-danger" title="{{ __('admin.products.actions.delete') }}" aria-label="{{ __('admin.products.actions.delete') }}">
                @include('admin.partials.icon', ['name' => 'trash', 'class' => 'h-4 w-4'])
            </button>
        </div>
    </div>

    <form action="{{ route('admin.products.update', ['locale' => app()->getLocale(), 'product' => $product]) }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PATCH')
        @include('admin.products.partials.form', ['product' => $product, 'categories' => $categories])
    </form>

    @include('admin.products.partials.delete-modal', ['product' => $product])
</div>
@endsection
