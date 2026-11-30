@extends('layouts.admin', ['title' => __('size_guide.admin.title')])

@section('content')
@php
    $initial = old('rows', $rows->map(fn ($r) => ['size' => $r->size, 'height_min' => $r->height_min, 'height_max' => $r->height_max])->all());
@endphp
<div class="admin-page max-w-4xl">
    <div class="admin-header">
        <div>
            <h1 class="admin-title">{{ __('size_guide.admin.title') }}</h1>
            <p class="admin-subtitle">{{ __('size_guide.admin.subtitle') }}</p>
        </div>
    </div>

    <form method="POST" action="{{ r('admin.size-guide.update') }}" class="admin-card overflow-hidden"
          x-data="{ rows: @js(array_values($initial)) }">
        @csrf
        @method('PUT')

        <div class="admin-card-header">
            <div class="flex items-center gap-3">
                <span class="stat-icon">@include('admin.partials.icon', ['name' => 'ruler'])</span>
                <div>
                    <h2 class="admin-card-title">{{ __('size_guide.admin.title') }}</h2>
                    <p class="admin-help mt-0.5">{{ __('admin_catalog.size_guide.preview') }}</p>
                </div>
            </div>
            <span class="pill pill-neutral" x-text="rows.length"></span>
        </div>

        <div class="admin-table-wrap" x-show="rows.length > 0">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>{{ __('size_guide.admin.size') }}</th>
                        <th>{{ __('size_guide.length_cm') }}</th>
                        <th>{{ __('size_guide.admin.height_min') }}</th>
                        <th>{{ __('size_guide.admin.height_max') }}</th>
                        <th><span class="sr-only">{{ __('size_guide.admin.remove') }}</span></th>
                    </tr>
                </thead>
                <tbody>
                    <template x-for="(row, i) in rows" :key="i">
                        <tr>
                            <td><input type="text" :name="`rows[${i}][size]`" x-model="row.size" required maxlength="10" dir="ltr" :aria-label="@js(__('size_guide.admin.size'))" class="admin-input w-20 py-1.5 text-center font-semibold"></td>
                            <td class="whitespace-nowrap text-primary-800/60" dir="ltr" x-text="isNaN(parseFloat(row.size)) ? '—' : Math.round(parseFloat(row.size) * 2.54) + ' cm'"></td>
                            <td><input type="number" :name="`rows[${i}][height_min]`" x-model="row.height_min" required min="100" max="230" :aria-label="@js(__('size_guide.admin.height_min'))" class="admin-input w-24 py-1.5 text-center"></td>
                            <td><input type="number" :name="`rows[${i}][height_max]`" x-model="row.height_max" required min="100" max="230" :aria-label="@js(__('size_guide.admin.height_max'))" class="admin-input w-24 py-1.5 text-center"></td>
                            <td class="text-end">
                                <button type="button" @click="rows.splice(i, 1)" class="icon-btn-danger" title="{{ __('size_guide.admin.remove') }}" aria-label="{{ __('size_guide.admin.remove') }}">
                                    @include('admin.partials.icon', ['name' => 'trash', 'class' => 'h-4 w-4'])
                                </button>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
        <div class="empty-state py-10" x-show="rows.length === 0" x-cloak>
            <span class="stat-icon h-12 w-12">@include('admin.partials.icon', ['name' => 'ruler', 'class' => 'h-6 w-6'])</span>
            <p class="text-sm">{{ __('admin_catalog.size_guide.empty') }}</p>
        </div>

        <div class="space-y-4 border-t border-primary-800/[0.06] px-5 py-4">
            <button type="button" @click="rows.push({ size: '', height_min: '', height_max: '' })" class="btn-ghost btn-sm h-9 border border-dashed border-primary-800/20 px-4">
                @include('admin.partials.icon', ['name' => 'plus', 'class' => 'h-4 w-4'])
                {{ __('size_guide.admin.add') }}
            </button>

            @if ($errors->any())
                <p class="flex items-start gap-2 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">
                    <span class="mt-0.5 shrink-0">@include('admin.partials.icon', ['name' => 'exclamation-triangle', 'class' => 'h-4 w-4'])</span>
                    {{ $errors->first() }}
                </p>
            @endif

            <p class="admin-help">{{ __('size_guide.admin.hint') }}</p>
        </div>

        <div class="flex justify-end border-t border-primary-800/[0.06] bg-sand-50/60 px-5 py-4">
            <button type="submit" class="btn-accent btn-sm">
                @include('admin.partials.icon', ['name' => 'check', 'class' => 'h-4 w-4'])
                {{ __('size_guide.admin.save') }}
            </button>
        </div>
    </form>
</div>
@endsection
