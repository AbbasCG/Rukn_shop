@extends('layouts.admin', ['title' => __('admin.categories.index.title')])

@section('content')
@php
    $categoryDeleteActionTemplate = route('admin.categories.destroy', ['locale' => app()->getLocale(), 'category' => '__CATEGORY__']);

    $totalCategories = \App\Models\Category::count();
    $activeCategories = \App\Models\Category::where('is_active', true)->count();
    $emptyCategories = \App\Models\Category::doesntHave('products')->count();
    $hasFilters = collect(request()->only(['q', 'status', 'sort']))->filter(fn ($v) => $v !== null && $v !== '')->isNotEmpty();
@endphp

<div x-data="{
    deleteModalOpen: false,
    deleteCategoryId: null,
    deleteCategoryName: '',
    deleteForm: null
}" @keydown.escape="deleteModalOpen = false" class="admin-page">

    <div class="admin-header">
        <div>
            <h1 class="admin-title">{{ __('admin.categories.index.title') }}</h1>
            <p class="admin-subtitle">{{ __('admin_catalog.categories.summary', ['total' => $totalCategories, 'empty' => $emptyCategories]) }}</p>
        </div>
        <a href="{{ r('admin.categories.create') }}" class="btn-accent btn-sm">
            @include('admin.partials.icon', ['name' => 'plus', 'class' => 'h-4 w-4'])
            {{ __('admin.categories.actions.add_new') }}
        </a>
    </div>

    {{-- KPIs --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3" data-reveal="up" data-reveal-stagger="60">
        <div class="stat-card">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="stat-label">{{ __('admin.categories.index.stats.total_categories') }}</p>
                    <p class="stat-value">{{ $totalCategories }}</p>
                    <p class="admin-help">{{ __('admin.categories.index.stats.in_catalog') }}</p>
                </div>
                <span class="stat-icon">@include('admin.partials.icon', ['name' => 'tag'])</span>
            </div>
        </div>
        <div class="stat-card">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="stat-label">{{ __('admin.categories.index.stats.active_categories') }}</p>
                    <p class="stat-value">{{ $activeCategories }}</p>
                    <p class="admin-help">{{ __('admin.categories.index.stats.published') }}</p>
                </div>
                <span class="stat-icon">@include('admin.partials.icon', ['name' => 'eye'])</span>
            </div>
        </div>
        <div class="stat-card">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="stat-label">{{ __('admin.categories.index.stats.no_products') }}</p>
                    <p class="stat-value">{{ $emptyCategories }}</p>
                    <p class="admin-help">{{ __('admin.categories.index.stats.empty_categories') }}</p>
                </div>
                <span class="stat-icon">@include('admin.partials.icon', ['name' => 'inbox'])</span>
            </div>
        </div>
    </div>

    {{-- Toolbar --}}
    <form method="GET" class="admin-toolbar" role="search">
        <div class="relative min-w-0 flex-1">
            <label for="q" class="sr-only">{{ __('admin.categories.index.filters.search') }}</label>
            <span class="pointer-events-none absolute inset-y-0 start-3 flex items-center text-primary-800/40">@include('admin.partials.icon', ['name' => 'search', 'class' => 'h-4 w-4'])</span>
            <input type="search" id="q" name="q" value="{{ request('q') }}"
                   placeholder="{{ __('admin.categories.index.filters.search_placeholder') }}" class="admin-input ps-9">
        </div>
        <div class="grid grid-cols-2 gap-3 sm:flex sm:items-center">
            <div>
                <label for="status" class="sr-only">{{ __('admin.categories.index.filters.status') }}</label>
                <select id="status" name="status" class="admin-input sm:w-40">
                    <option value="">{{ __('admin.categories.index.filters.all_categories') }}</option>
                    <option value="active" @selected(request('status') === 'active')>{{ __('admin.categories.status.active') }}</option>
                    <option value="inactive" @selected(request('status') === 'inactive')>{{ __('admin.categories.status.inactive') }}</option>
                </select>
            </div>
            <div>
                <label for="sort" class="sr-only">{{ __('admin.categories.index.filters.sort_by') }}</label>
                <select id="sort" name="sort" class="admin-input sm:w-44">
                    <option value="name_asc" @selected(request('sort', 'name_asc') === 'name_asc')>{{ __('admin.categories.index.filters.sort_name_asc') }}</option>
                    <option value="name_desc" @selected(request('sort') === 'name_desc')>{{ __('admin.categories.index.filters.sort_name_desc') }}</option>
                    <option value="newest" @selected(request('sort') === 'newest')>{{ __('admin.categories.index.filters.sort_newest') }}</option>
                    <option value="oldest" @selected(request('sort') === 'oldest')>{{ __('admin.categories.index.filters.sort_oldest') }}</option>
                    <option value="products" @selected(request('sort') === 'products')>{{ __('admin.categories.index.filters.sort_most_products') }}</option>
                </select>
            </div>
            <div class="col-span-2 flex items-center gap-2">
                <button type="submit" class="btn-primary btn-sm flex-1 sm:flex-none">{{ __('admin.categories.actions.search') }}</button>
                @if ($hasFilters)
                    <a href="{{ r('admin.categories.index') }}" class="icon-btn" title="{{ __('admin.categories.actions.reset') }}" aria-label="{{ __('admin.categories.actions.reset') }}">
                        @include('admin.partials.icon', ['name' => 'x-mark', 'class' => 'h-4 w-4'])
                    </a>
                @endif
            </div>
        </div>
    </form>

    {{-- Table --}}
    <div class="admin-card overflow-hidden">
        @if($categories->count() > 0)
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>{{ __('admin.categories.table.name') }}</th>
                            <th>{{ __('admin.categories.table.slug') }}</th>
                            <th>{{ __('admin.categories.table.products') }}</th>
                            <th>{{ __('admin.categories.table.status') }}</th>
                            <th class="hidden lg:table-cell">{{ __('admin.categories.table.created') }}</th>
                            <th class="text-end"><span class="sr-only">{{ __('admin.categories.table.actions') }}</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($categories as $category)
                            @php $count = $category->products_count ?? 0; @endphp
                            <tr>
                                <td>
                                    <div class="flex min-w-[12rem] items-center gap-3">
                                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-sand-100 text-oud-600">@include('admin.partials.icon', ['name' => 'tag', 'class' => 'h-4 w-4'])</span>
                                        <div class="min-w-0">
                                            <a href="{{ route('admin.categories.edit', ['locale' => app()->getLocale(), 'category' => $category]) }}" class="block truncate font-medium text-primary-800 hover:text-accent-500">{{ $category->display_name }}</a>
                                            <div class="mt-1 flex gap-1">
                                                @foreach (['nl', 'en', 'ar'] as $code)
                                                    @php $hasName = filled($category->name_translations[$code] ?? null); @endphp
                                                    <span class="rounded px-1.5 py-px text-[10px] font-semibold uppercase {{ $hasName ? 'bg-emerald-50 text-emerald-700' : 'bg-primary-800/5 text-primary-800/35' }}"
                                                          title="{{ $hasName ? $category->name_translations[$code] : __('admin_catalog.categories.translations_missing') }}">{{ $code }}</span>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td><span class="font-mono text-xs text-primary-800/60" dir="ltr">{{ $category->slug }}</span></td>
                                <td class="whitespace-nowrap">
                                    @if ($count > 0)
                                        <a href="{{ route('admin.products.index', ['locale' => app()->getLocale(), 'category' => $category->slug]) }}"
                                           class="inline-flex items-center gap-1.5 font-semibold text-primary-800 hover:text-accent-500">
                                            {{ trans_choice('admin_catalog.categories.products_count', $count, ['count' => $count]) }}
                                            <span class="inline-block text-primary-800/30 rtl:rotate-180" aria-hidden="true">→</span>
                                        </a>
                                    @else
                                        <span class="text-primary-800/40">{{ trans_choice('admin_catalog.categories.products_count', 0) }}</span>
                                    @endif
                                </td>
                                <td>
                                    @if($category->is_active)
                                        <span class="pill pill-success">{{ __('admin.categories.status.active') }}</span>
                                    @else
                                        <span class="pill pill-neutral">{{ __('admin.categories.status.inactive') }}</span>
                                    @endif
                                </td>
                                <td class="hidden whitespace-nowrap text-primary-800/60 lg:table-cell">{{ $category->created_at->translatedFormat('j M Y') }}</td>
                                <td class="text-end">
                                    <div class="flex items-center justify-end gap-0.5">
                                        <a href="{{ route('admin.categories.edit', ['locale' => app()->getLocale(), 'category' => $category]) }}"
                                           class="icon-btn" title="{{ __('admin.categories.actions.edit') }}" aria-label="{{ __('admin.categories.actions.edit') }}: {{ $category->display_name }}">
                                            @include('admin.partials.icon', ['name' => 'pencil', 'class' => 'h-4 w-4'])
                                        </a>
                                        <button type="button"
                                                @click="deleteModalOpen = true; deleteCategoryId = '{{ $category->id }}'; deleteCategoryName = @js($category->display_name);"
                                                class="icon-btn-danger"
                                                title="{{ $count > 0 ? __('admin_catalog.categories.has_products_hint') : __('admin.categories.actions.delete') }}"
                                                aria-label="{{ __('admin.categories.actions.delete') }}: {{ $category->display_name }}">
                                            @include('admin.partials.icon', ['name' => 'trash', 'class' => 'h-4 w-4'])
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($categories->hasPages())
                <div class="border-t border-primary-800/[0.06] px-5 py-4">
                    {{ $categories->links() }}
                </div>
            @endif
        @else
            <div class="empty-state">
                <span class="stat-icon h-12 w-12">@include('admin.partials.icon', ['name' => $hasFilters ? 'search' : 'tag', 'class' => 'h-6 w-6'])</span>
                <p class="text-base font-semibold text-primary-800">{{ $hasFilters ? __('admin_catalog.categories.no_match_title') : __('admin.categories.empty.title') }}</p>
                <p class="max-w-sm text-sm">{{ __('admin.categories.empty.subtitle') }}</p>
                <div class="mt-2 flex flex-wrap justify-center gap-2">
                    @if ($hasFilters)
                        <a href="{{ r('admin.categories.index') }}" class="btn-ghost btn-sm border border-primary-800/10">{{ __('admin.categories.actions.reset') }}</a>
                    @endif
                    <a href="{{ r('admin.categories.create') }}" class="btn-accent btn-sm">
                        @include('admin.partials.icon', ['name' => 'plus', 'class' => 'h-4 w-4'])
                        {{ __('admin.categories.actions.add_new') }}
                    </a>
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
             role="dialog" aria-modal="true" aria-labelledby="delete-category-title"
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
                    <h3 id="delete-category-title" class="text-lg font-semibold text-primary-800">{{ __('admin.categories.delete_modal.title') }}</h3>
                    <p class="text-sm text-primary-800/70">
                        {{ __('admin.categories.delete_modal.message') }} <span class="font-semibold text-primary-800" x-text="deleteCategoryName"></span>? {{ __('admin.categories.delete_modal.cannot_undo') }}
                    </p>
                    <p class="text-xs text-primary-800/50">{{ __('admin.categories.delete_modal.reassign_note') }}</p>
                </div>
            </div>
            <div class="flex items-center justify-end gap-2">
                <button type="button" @click="deleteModalOpen = false" class="btn-ghost btn-sm">
                    {{ __('admin.categories.actions.cancel') }}
                </button>
                <form :action="'{{ $categoryDeleteActionTemplate }}'.replace('__CATEGORY__', deleteCategoryId)"
                      method="POST"
                      style="display: none;"
                      @keydown.enter.window="if (deleteModalOpen) this.submit()"
                      id="deleteForm">
                    @csrf
                    @method('DELETE')
                </form>
                <button type="button"
                        @click="document.getElementById('deleteForm').submit(); deleteModalOpen = false;"
                        class="btn-danger btn-sm">
                    {{ __('admin.categories.actions.delete') }}
                </button>
            </div>
        </div>
    </div>
</div>
@endsection
