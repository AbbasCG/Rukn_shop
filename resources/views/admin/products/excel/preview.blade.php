@extends('layouts.admin', ['title' => __('product_import.title')])

@section('content')
@php
    $created = collect($plan['products'])->where('action', 'create');
    $updated = collect($plan['products'])->where('action', 'update');
    $show = function ($value) {
        if (is_bool($value)) {
            return $value ? __('product_import.yes') : __('product_import.no');
        }
        if ($value === null || $value === '') {
            return '—';
        }

        return \Illuminate\Support\Str::limit((string) $value, 60);
    };
    $changeRows = collect($updated->all())->map(fn ($item) => $item + ['kind' => 'product'])
        ->concat(collect($plan['variants'])->map(fn ($item) => $item + ['kind' => 'variant']));
    $hasChanges = $plan['products'] || $plan['variants'];
    $errorCount = count($plan['errors']);
@endphp
<div class="admin-page max-w-6xl">
    <div class="admin-header">
        <div>
            <h1 class="admin-title">{{ __('product_import.preview_title') }}</h1>
            <p class="admin-subtitle">{{ __('product_import.preview_subtitle') }}</p>
        </div>
        @if ($errorCount)
            <span class="pill pill-danger">{{ __('admin_catalog.excel.errors') }}: {{ $errorCount }}</span>
        @elseif ($hasChanges)
            <span class="pill pill-success">{{ __('admin_catalog.excel.ready') }}</span>
        @endif
    </div>

    @include('admin.products.excel.steps', ['current' => $errorCount ? 3 : 4])

    {{-- Counts --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3" data-reveal="up" data-reveal-stagger="60">
        <div class="stat-card">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="stat-label">{{ __('product_import.new_products') }}</p>
                    <p class="stat-value">{{ $created->count() }}</p>
                </div>
                <span class="stat-icon bg-emerald-50 text-emerald-700">@include('admin.partials.icon', ['name' => 'plus'])</span>
            </div>
        </div>
        <div class="stat-card">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="stat-label">{{ __('product_import.changed_products') }}</p>
                    <p class="stat-value">{{ $updated->count() }}</p>
                </div>
                <span class="stat-icon bg-sky-50 text-sky-700">@include('admin.partials.icon', ['name' => 'pencil'])</span>
            </div>
        </div>
        <div class="stat-card">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="stat-label">{{ __('product_import.changed_variants') }}</p>
                    <p class="stat-value">{{ count($plan['variants']) }}</p>
                </div>
                <span class="stat-icon">@include('admin.partials.icon', ['name' => 'squares'])</span>
            </div>
        </div>
    </div>

    {{-- Problems --}}
    @if ($plan['errors'])
        <section role="alert" class="admin-card overflow-hidden border-red-200">
            <div class="flex items-start gap-3 border-b border-red-100 bg-red-50 px-5 py-4 text-red-800">
                <span class="mt-0.5 shrink-0">@include('admin.partials.icon', ['name' => 'exclamation-triangle'])</span>
                <p class="text-sm font-semibold">{{ __('product_import.has_errors', ['count' => $errorCount]) }}</p>
            </div>
            <ul class="divide-y divide-primary-800/[0.05] text-sm">
                @foreach (array_slice($plan['errors'], 0, 50) as $error)
                    <li class="flex items-start gap-3 px-5 py-2.5">
                        <span class="pill pill-danger shrink-0">{{ __('admin_catalog.excel.error') }}</span>
                        <span class="text-primary-800/80">{{ $error }}</span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    @if ($plan['warnings'])
        <section class="rounded-2xl border border-amber-200 bg-amber-50 px-5 py-4 text-sm text-amber-900">
            <p class="mb-2 flex items-center gap-2 font-semibold">
                @include('admin.partials.icon', ['name' => 'exclamation-triangle', 'class' => 'h-4 w-4'])
                {{ __('admin_catalog.excel.warnings') }}
            </p>
            <ul class="list-disc space-y-1 ps-5">
                @foreach ($plan['warnings'] as $warning)<li>{{ $warning }}</li>@endforeach
            </ul>
        </section>
    @endif

    {{-- Diff --}}
    @if ($hasChanges)
        <section class="admin-card overflow-hidden">
            <div class="admin-card-header">
                <h2 class="admin-card-title">{{ __('admin_catalog.excel.changes') }}</h2>
                <div class="flex flex-wrap gap-1.5">
                    @if ($created->count())<span class="pill pill-success">{{ __('product_import.new') }} · {{ $created->count() }}</span>@endif
                    @if ($changeRows->count())<span class="pill pill-info">{{ __('admin_catalog.excel.changed') }} · {{ $changeRows->count() }}</span>@endif
                </div>
            </div>
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>{{ __('product_import.what') }}</th>
                            <th>{{ __('product_import.field') }}</th>
                            <th>{{ __('product_import.from') }}</th>
                            <th>{{ __('product_import.to') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($created as $item)
                            <tr class="bg-emerald-50/40">
                                <td class="font-medium">
                                    <div class="flex min-w-[12rem] items-center gap-2">
                                        <span class="pill pill-success">{{ __('product_import.new') }}</span>
                                        <bdi>{{ $item['name'] }}</bdi>
                                    </div>
                                </td>
                                <td class="text-primary-800/70" colspan="3">
                                    <span class="whitespace-nowrap">{{ __('product_import.fields.price') }}: <strong class="font-semibold text-primary-800">{{ money($item['values']['price']) }}</strong></span>
                                    <span class="mx-1.5 text-primary-800/25" aria-hidden="true">·</span>
                                    <span class="whitespace-nowrap">{{ __('product_import.fields.stock') }}: <strong class="font-semibold text-primary-800">{{ $item['values']['stock'] }}</strong></span>
                                    <span class="mx-1.5 text-primary-800/25" aria-hidden="true">·</span>
                                    <span class="whitespace-nowrap">{{ __('product_import.fields.is_active') }}: <strong class="font-semibold text-primary-800">{{ $show($item['values']['is_active']) }}</strong></span>
                                </td>
                            </tr>
                        @endforeach
                        @foreach ($changeRows as $item)
                            @foreach ($item['changes'] as $field => $change)
                                <tr>
                                    <td class="font-medium">
                                        @if ($loop->first)
                                            <div class="flex min-w-[12rem] items-center gap-2">
                                                @if ($item['kind'] === 'variant')
                                                    <span class="pill pill-gold">{{ __('admin_catalog.excel.variant') }}</span>
                                                @else
                                                    <span class="pill pill-info">{{ __('admin_catalog.excel.changed') }}</span>
                                                @endif
                                                <bdi>{{ $item['name'] }}</bdi>
                                            </div>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap text-primary-800/70">{{ __('product_import.fields.' . $field) }}</td>
                                    <td class="text-primary-800/45 line-through"><bdi>{{ $show($change['from']) }}</bdi></td>
                                    <td class="font-medium text-emerald-700"><bdi>{{ $show($change['to']) }}</bdi></td>
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @elseif (! $plan['errors'])
        <div class="admin-card empty-state">
            <span class="stat-icon h-12 w-12">@include('admin.partials.icon', ['name' => 'check', 'class' => 'h-6 w-6'])</span>
            <p class="text-sm">{{ __('product_import.nothing') }}</p>
        </div>
    @endif

    {{-- Actions --}}
    <div class="flex flex-wrap items-center justify-end gap-2">
        <form method="POST" action="{{ r('admin.products-excel.cancel') }}">
            @csrf
            <button type="submit" class="btn-ghost btn-sm border border-primary-800/10">
                @if ($plan['errors'])
                    @include('admin.partials.icon', ['name' => 'arrow-up-tray', 'class' => 'h-4 w-4'])
                @endif
                {{ $plan['errors'] ? __('product_import.upload_again') : __('product_import.cancel') }}
            </button>
        </form>
        @if (! $plan['errors'] && $hasChanges)
            <form method="POST" action="{{ r('admin.products-excel.apply') }}">
                @csrf
                <button type="submit" class="btn-accent btn-sm">
                    @include('admin.partials.icon', ['name' => 'check', 'class' => 'h-4 w-4'])
                    {{ __('product_import.apply') }}
                </button>
            </form>
        @endif
    </div>
</div>
@endsection
