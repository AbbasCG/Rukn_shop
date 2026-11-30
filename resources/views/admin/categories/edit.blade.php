@extends('layouts.admin', ['title' => __('admin.categories.edit.title')])

@section('content')
<div class="admin-page max-w-5xl">
    <div class="admin-header">
        <div>
            <a href="{{ route('admin.categories.index', ['locale' => app()->getLocale()]) }}" class="inline-flex items-center gap-1.5 text-sm text-primary-800/60 hover:text-primary-800">
                @include('admin.partials.icon', ['name' => 'arrow-left', 'class' => 'h-4 w-4 rtl:rotate-180'])
                {{ __('admin_catalog.back_to_categories') }}
            </a>
            <div class="mt-2 flex flex-wrap items-center gap-2">
                <h1 class="admin-title">{{ $category->display_name }}</h1>
                @if ($category->is_active)
                    <span class="pill pill-success">{{ __('admin.categories.status.active') }}</span>
                @else
                    <span class="pill pill-neutral">{{ __('admin.categories.status.inactive') }}</span>
                @endif
            </div>
            <p class="admin-subtitle">{{ __('admin.categories.edit.subtitle') }}</p>
        </div>
        <a href="{{ route('admin.products.index', ['locale' => app()->getLocale(), 'category' => $category->slug]) }}" class="btn-ghost btn-sm border border-primary-800/10">
            @include('admin.partials.icon', ['name' => 'archive-box', 'class' => 'h-4 w-4'])
            {{ __('admin_catalog.categories.view_products') }}
        </a>
    </div>

    <form action="{{ route('admin.categories.update', ['locale' => app()->getLocale(), 'category' => $category]) }}" method="POST">
        @csrf
        @method('PATCH')
        @include('admin.categories.partials.form', ['category' => $category])
    </form>
</div>
@endsection
