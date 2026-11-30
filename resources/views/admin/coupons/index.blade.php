@extends('layouts.admin', ['title' => __('coupons.admin.title')])

@section('content')
@php
    $activeCount = $coupons->where('is_active', true)->count();
    $totalUses = (int) $coupons->sum('uses_count');
    $openForm = $errors->any() || $coupons->isEmpty();
@endphp
<div class="admin-page" x-data="{ creating: @js($openForm) }">
    <div class="admin-header">
        <div>
            <h1 class="admin-title">{{ __('coupons.admin.title') }}</h1>
            <p class="admin-subtitle max-w-2xl">{{ __('coupons.admin.subtitle') }}</p>
        </div>
        <button type="button" class="btn-accent btn-sm" @click="creating = ! creating; if (creating) $nextTick(() => document.getElementById('code')?.focus())" :aria-expanded="creating" aria-controls="new-coupon">
            @include('admin.partials.icon', ['name' => 'plus', 'class' => 'h-4 w-4'])
            {{ __('coupons.admin.new') }}
        </button>
    </div>

    {{-- Stats --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3" data-reveal="up" data-reveal-stagger="60">
        @foreach ([
            ['label' => __('admin_people.coupons.stat_total'), 'value' => $coupons->count(), 'icon' => 'ticket'],
            ['label' => __('admin_people.coupons.stat_active'), 'value' => $activeCount, 'icon' => 'check'],
            ['label' => __('admin_people.coupons.stat_uses'), 'value' => $totalUses, 'icon' => 'shopping-bag'],
        ] as $stat)
            <div class="stat-card">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="stat-label">{{ $stat['label'] }}</p>
                        <p class="stat-value">{{ number_format($stat['value']) }}</p>
                    </div>
                    <span class="stat-icon">@include('admin.partials.icon', ['name' => $stat['icon'], 'class' => 'h-5 w-5'])</span>
                </div>
            </div>
        @endforeach
    </div>

    {{-- New code --}}
    <form id="new-coupon" method="POST" action="{{ r('admin.coupons.store') }}" class="admin-card" x-show="creating" x-transition.opacity @if(! $openForm) style="display: none" @endif>
        @csrf
        <div class="admin-card-header">
            <h2 class="admin-card-title">{{ __('coupons.admin.new') }}</h2>
            <button type="button" class="icon-btn" @click="creating = false" aria-label="{{ __('admin_people.coupons.cancel') }}">
                @include('admin.partials.icon', ['name' => 'x-mark', 'class' => 'h-4 w-4'])
            </button>
        </div>
        <div class="admin-card-body">
            @include('admin.coupons._form', ['coupon' => null])
        </div>
        <div class="flex items-center justify-end gap-2 border-t border-primary-800/[0.06] px-5 py-4">
            <button type="button" class="btn-ghost btn-sm" @click="creating = false">{{ __('admin_people.coupons.cancel') }}</button>
            <button type="submit" class="btn-accent btn-sm">{{ __('coupons.admin.create') }}</button>
        </div>
    </form>

    {{-- Codes --}}
    <div class="admin-card overflow-hidden">
        @if ($coupons->isNotEmpty())
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>{{ __('coupons.admin.code') }}</th>
                            <th>{{ __('coupons.admin.kind') }}</th>
                            <th>{{ __('coupons.admin.min_order') }}</th>
                            <th class="text-end">{{ __('coupons.admin.uses') }}</th>
                            <th>{{ __('coupons.admin.status') }}</th>
                            <th class="relative text-end"><span class="sr-only">{{ __('coupons.admin.edit') }}</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($coupons as $coupon)
                            <tr class="{{ $coupon->is_active ? '' : 'text-primary-800/55' }}">
                                <td>
                                    <div class="relative flex min-w-[12rem] items-center gap-2" x-data="{ copied: false }">
                                        <span class="rounded-lg border border-dashed border-primary-800/20 bg-sand-50 px-2.5 py-1 font-mono text-sm font-semibold tracking-wider text-primary-800" dir="ltr">{{ $coupon->code }}</span>
                                        <button type="button" class="icon-btn h-8 w-8"
                                                @click="navigator.clipboard?.writeText(@js($coupon->code)).then(() => { copied = true; setTimeout(() => copied = false, 1500) })"
                                                :title="copied ? @js(__('admin_people.coupons.copied')) : @js(__('admin_people.coupons.copy'))"
                                                aria-label="{{ __('admin_people.coupons.copy') }}: {{ $coupon->code }}">
                                            <span x-show="! copied">@include('admin.partials.icon', ['name' => 'clipboard', 'class' => 'h-4 w-4'])</span>
                                            <span x-show="copied" style="display: none" class="text-emerald-600">@include('admin.partials.icon', ['name' => 'check', 'class' => 'h-4 w-4'])</span>
                                        </button>
                                        <span class="sr-only" aria-live="polite" x-text="copied ? @js(__('admin_people.coupons.copied')) : ''"></span>
                                    </div>
                                    @if ($coupon->note)<p class="mt-1 max-w-xs truncate text-xs text-primary-800/50" title="{{ $coupon->note }}">{{ $coupon->note }}</p>@endif
                                </td>
                                <td>
                                    <span class="inline-flex items-center gap-1.5 whitespace-nowrap text-sm">
                                        @include('admin.partials.icon', ['name' => 'truck', 'class' => 'h-4 w-4 text-primary-800/45'])
                                        {{ __('coupons.kinds.' . $coupon->type) }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap tabular-nums">
                                    {!! $coupon->min_order_amount !== null ? e(money($coupon->min_order_amount)) : '<span class="text-primary-800/45">' . e(__('admin_people.coupons.no_minimum')) . '</span>' !!}
                                </td>
                                <td class="text-end tabular-nums">{{ number_format($coupon->uses_count) }}</td>
                                <td>
                                    <span class="pill {{ $coupon->is_active ? 'pill-success' : 'pill-neutral' }}">{{ $coupon->is_active ? __('coupons.admin.on') : __('coupons.admin.off') }}</span>
                                    <p class="mt-1 text-[11px] text-primary-800/45">{{ __('admin_people.coupons.created', ['date' => $coupon->created_at?->translatedFormat('j M Y')]) }}</p>
                                </td>
                                <td>
                                    <div class="flex items-center justify-end gap-1">
                                        <a href="{{ r('admin.coupons.edit', $coupon) }}" class="icon-btn" title="{{ __('coupons.admin.edit') }}" aria-label="{{ __('coupons.admin.edit') }}: {{ $coupon->code }}">
                                            @include('admin.partials.icon', ['name' => 'pencil', 'class' => 'h-4 w-4'])
                                        </a>
                                        <form method="POST" action="{{ r('admin.coupons.destroy', $coupon) }}" onsubmit="return confirm(@js(__('coupons.admin.delete_confirm')))">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="icon-btn-danger" title="{{ __('coupons.admin.delete') }}" aria-label="{{ __('coupons.admin.delete') }}: {{ $coupon->code }}">
                                                @include('admin.partials.icon', ['name' => 'trash', 'class' => 'h-4 w-4'])
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="empty-state">
                <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-sand-100 text-primary-800/50">
                    @include('admin.partials.icon', ['name' => 'ticket', 'class' => 'h-7 w-7'])
                </span>
                <p class="text-base font-semibold text-primary-800">{{ __('coupons.admin.empty') }}</p>
                <p class="max-w-sm text-sm">{{ __('admin_people.coupons.empty_hint') }}</p>
            </div>
        @endif
    </div>
</div>
@endsection
