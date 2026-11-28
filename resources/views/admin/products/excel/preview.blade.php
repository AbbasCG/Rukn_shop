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
@endphp
<div class="w-full max-w-5xl mx-auto space-y-6">
    <div>
        <h1 class="text-3xl font-bold text-primary-dark">{{ __('product_import.preview_title') }}</h1>
        <p class="text-sm text-primary-dark/60 mt-1">{{ __('product_import.preview_subtitle') }}</p>
    </div>

    <div class="grid grid-cols-3 gap-4">
        <div class="bg-white rounded-xl shadow p-5"><p class="text-sm text-primary-dark/60">{{ __('product_import.new_products') }}</p><p class="text-3xl font-bold text-primary-dark">{{ $created->count() }}</p></div>
        <div class="bg-white rounded-xl shadow p-5"><p class="text-sm text-primary-dark/60">{{ __('product_import.changed_products') }}</p><p class="text-3xl font-bold text-primary-dark">{{ $updated->count() }}</p></div>
        <div class="bg-white rounded-xl shadow p-5"><p class="text-sm text-primary-dark/60">{{ __('product_import.changed_variants') }}</p><p class="text-3xl font-bold text-primary-dark">{{ count($plan['variants']) }}</p></div>
    </div>

    @if ($plan['errors'])
        <div role="alert" class="rounded-xl border border-red-200 bg-red-50 p-5 text-sm text-red-800">
            <p class="font-semibold">{{ __('product_import.has_errors', ['count' => count($plan['errors'])]) }}</p>
            <ul class="mt-2 list-disc ps-5 space-y-1">
                @foreach (array_slice($plan['errors'], 0, 50) as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
    @endif
    @if ($plan['warnings'])
        <div class="rounded-xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-900">
            <ul class="list-disc ps-5 space-y-1">
                @foreach ($plan['warnings'] as $warning)<li>{{ $warning }}</li>@endforeach
            </ul>
        </div>
    @endif

    @if ($plan['products'] || $plan['variants'])
        <div class="bg-white rounded-xl shadow overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-gray-50 text-primary-dark/70">
                    <tr>
                        <th class="px-4 py-3 text-start font-medium">{{ __('product_import.what') }}</th>
                        <th class="px-4 py-3 text-start font-medium">{{ __('product_import.field') }}</th>
                        <th class="px-4 py-3 text-start font-medium">{{ __('product_import.from') }}</th>
                        <th class="px-4 py-3 text-start font-medium">{{ __('product_import.to') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach ($created as $item)
                        <tr class="bg-emerald-50/40">
                            <td class="px-4 py-2 font-medium text-primary-dark"><span class="me-1 rounded bg-emerald-100 px-1.5 text-xs text-emerald-800">{{ __('product_import.new') }}</span><bdi>{{ $item['name'] }}</bdi></td>
                            <td class="px-4 py-2 text-primary-dark/70" colspan="3">
                                {{ __('product_import.fields.price') }}: {{ money($item['values']['price']) }} · {{ __('product_import.fields.stock') }}: {{ $item['values']['stock'] }} · {{ __('product_import.fields.is_active') }}: {{ $show($item['values']['is_active']) }}
                            </td>
                        </tr>
                    @endforeach
                    @foreach (array_merge($updated->all(), $plan['variants']) as $item)
                        @foreach ($item['changes'] as $field => $change)
                            <tr>
                                <td class="px-4 py-2 font-medium text-primary-dark">@if ($loop->first)<bdi>{{ $item['name'] }}</bdi>@endif</td>
                                <td class="px-4 py-2 text-primary-dark/70">{{ __('product_import.fields.' . $field) }}</td>
                                <td class="px-4 py-2 text-primary-dark/50 line-through"><bdi>{{ $show($change['from']) }}</bdi></td>
                                <td class="px-4 py-2 text-primary-dark"><bdi>{{ $show($change['to']) }}</bdi></td>
                            </tr>
                        @endforeach
                    @endforeach
                </tbody>
            </table>
        </div>
    @elseif (! $plan['errors'])
        <p class="rounded-xl bg-white p-6 text-sm text-primary-dark/70 shadow">{{ __('product_import.nothing') }}</p>
    @endif

    <div class="flex flex-wrap gap-3">
        @if (! $plan['errors'] && ($plan['products'] || $plan['variants']))
            <form method="POST" action="{{ r('admin.products-excel.apply') }}">
                @csrf
                <button type="submit" class="rounded-lg bg-primary-dark px-5 py-2.5 text-sm font-semibold text-white hover:bg-primary-dark/90">{{ __('product_import.apply') }}</button>
            </form>
        @endif
        <form method="POST" action="{{ r('admin.products-excel.cancel') }}">
            @csrf
            <button type="submit" class="rounded-lg border border-primary-gray px-5 py-2.5 text-sm font-semibold text-primary-dark hover:bg-primary-gray">{{ $plan['errors'] ? __('product_import.upload_again') : __('product_import.cancel') }}</button>
        </form>
    </div>
</div>
@endsection
