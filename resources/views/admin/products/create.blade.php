@extends('layouts.admin', ['title' => __('admin.products.create.title')])

@section('content')
<div class="admin-page">
    <div class="admin-header">
        <div>
            <a href="{{ r('admin.products.index') }}" class="inline-flex items-center gap-1.5 text-sm text-primary-800/60 hover:text-primary-800">
                @include('admin.partials.icon', ['name' => 'arrow-left', 'class' => 'h-4 w-4 rtl:rotate-180'])
                {{ __('admin_catalog.back_to_products') }}
            </a>
            <h1 class="admin-title mt-2">{{ __('admin.products.create.title') }}</h1>
            <p class="admin-subtitle">{{ __('admin.products.create.subtitle') }}</p>
        </div>
        <a href="{{ r('admin.products-excel.index') }}" class="btn-ghost btn-sm border border-primary-800/10">
            @include('admin.partials.icon', ['name' => 'table-cells', 'class' => 'h-4 w-4'])
            {{ __('product_import.button') }}
        </a>
    </div>

    <form action="{{ r('admin.products.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        @include('admin.products.partials.form', ['categories' => $categories])
    </form>
</div>
@endsection
