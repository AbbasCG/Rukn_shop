@extends('layouts.admin', ['title' => __('coupons.admin.title')])

@section('content')
<div class="admin-page max-w-5xl">
    <div class="admin-header">
        <div>
            <a href="{{ r('admin.coupons.index') }}" class="inline-flex items-center gap-1.5 text-sm text-primary-800/60 transition hover:text-primary-800">
                @include('admin.partials.icon', ['name' => 'arrow-left', 'class' => 'h-4 w-4 rtl:rotate-180'])
                {{ __('admin_people.coupons.all_codes') }}
            </a>
            <h1 class="admin-title mt-2 font-mono tracking-wider" dir="ltr">{{ $coupon->code }}</h1>
            <div class="mt-2 flex flex-wrap items-center gap-2 text-xs text-primary-800/55">
                <span class="pill {{ $coupon->is_active ? 'pill-success' : 'pill-neutral' }}">{{ $coupon->is_active ? __('coupons.admin.on') : __('coupons.admin.off') }}</span>
                <span>{{ __('coupons.admin.uses') }}: {{ $coupon->uses_count }}</span>
                <span aria-hidden="true">·</span>
                <span>{{ __('admin_people.coupons.created', ['date' => $coupon->created_at?->translatedFormat('j M Y')]) }}</span>
            </div>
        </div>
    </div>

    <form method="POST" action="{{ r('admin.coupons.update', $coupon) }}" class="admin-card">
        @csrf @method('PUT')
        <div class="admin-card-header">
            <h2 class="admin-card-title">{{ __('admin_people.coupons.details') }}</h2>
            <span class="text-xs text-primary-800/50">{{ trans_choice('admin_people.coupons.used_times', $coupon->uses_count, ['count' => $coupon->uses_count]) }}</span>
        </div>
        <div class="admin-card-body">
            @include('admin.coupons._form', ['coupon' => $coupon])
        </div>
        <div class="flex items-center justify-end gap-2 border-t border-primary-800/[0.06] px-5 py-4">
            <a href="{{ r('admin.coupons.index') }}" class="btn-ghost btn-sm">{{ __('admin_people.coupons.cancel') }}</a>
            <button type="submit" class="btn-accent btn-sm">
                @include('admin.partials.icon', ['name' => 'check', 'class' => 'h-4 w-4'])
                {{ __('coupons.admin.save') }}
            </button>
        </div>
    </form>

    <section class="flex flex-col gap-4 rounded-2xl border border-red-200 bg-red-50/40 p-5 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="flex items-center gap-2 text-base font-semibold text-red-700">
                @include('admin.partials.icon', ['name' => 'exclamation-triangle', 'class' => 'h-5 w-5'])
                {{ __('admin_people.users.danger_title') }}
            </h2>
            <p class="mt-1 text-sm text-primary-800/65">{{ __('admin_people.coupons.danger_text') }}</p>
        </div>
        <form method="POST" action="{{ r('admin.coupons.destroy', $coupon) }}" onsubmit="return confirm(@js(__('coupons.admin.delete_confirm')))">
            @csrf @method('DELETE')
            <button type="submit" class="btn-danger btn-sm">
                @include('admin.partials.icon', ['name' => 'trash', 'class' => 'h-4 w-4'])
                {{ __('coupons.admin.delete') }}
            </button>
        </form>
    </section>
</div>
@endsection
