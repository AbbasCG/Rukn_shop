@extends('layouts.admin', ['title' => __('reviews.admin.title')])

@section('content')
@php
    $reviewTone = ['pending' => 'pill-warning', 'approved' => 'pill-success', 'rejected' => 'pill-danger'];
@endphp
<div class="admin-page">
    <div class="admin-header">
        <div>
            <h1 class="admin-title">{{ __('reviews.admin.title') }}</h1>
            <p class="admin-subtitle">{{ __('reviews.admin.subtitle') }}</p>
        </div>

        <div class="-mx-4 overflow-x-auto px-4 sm:mx-0 sm:px-0">
            <nav class="segmented" aria-label="{{ __('reviews.admin.title') }}">
                @foreach (\App\Models\Review::STATUSES as $option)
                    <a href="{{ r('admin.reviews.index', ['status' => $option]) }}"
                       @if ($status === $option) aria-current="page" @endif
                       class="inline-flex items-center gap-1.5 whitespace-nowrap">
                        {{ __('reviews.admin.filters.' . $option) }}
                        <span class="text-xs tabular-nums {{ $option === 'pending' && ($counts[$option] ?? 0) > 0 ? 'rounded-full bg-amber-100 px-1.5 text-amber-800' : 'text-primary-800/40' }}">{{ $counts[$option] ?? 0 }}</span>
                    </a>
                @endforeach
            </nav>
        </div>
    </div>

    @if ($reviews->count() > 0)
        <div class="grid gap-4 lg:grid-cols-2" data-reveal="up" data-reveal-stagger="60">
            @foreach ($reviews as $review)
                <article class="admin-card flex flex-col {{ $review->status === 'pending' ? 'ring-1 ring-amber-200' : '' }}">
                    <header class="flex items-start gap-3 p-5 pb-0">
                        @if ($review->product)
                            <img src="{{ $review->product->primaryImageUrl() ?? asset(\App\Models\Product::FALLBACK_IMAGE) }}" alt="" width="48" height="48" loading="lazy"
                                 class="h-12 w-12 shrink-0 rounded-xl border border-primary-800/[0.06] object-cover"
                                 onerror="this.src='{{ asset(\App\Models\Product::FALLBACK_IMAGE) }}'">
                        @else
                            <span class="stat-icon h-12 w-12 shrink-0">@include('admin.partials.icon', ['name' => 'archive-box', 'class' => 'h-5 w-5'])</span>
                        @endif
                        <div class="min-w-0 flex-1">
                            <div class="flex items-start justify-between gap-2">
                                <h2 class="min-w-0 font-semibold text-primary-800">
                                    @if ($review->product)
                                        <a href="{{ r('products.show', $review->product) }}" target="_blank" rel="noopener" class="hover:text-accent-500" title="{{ __('admin_sales.reviews.view_product') }}"><bdi>{{ $review->product->name }}</bdi></a>
                                    @else
                                        {{ __('email.order.unavailable_product') }}
                                    @endif
                                </h2>
                                <span class="pill {{ $reviewTone[$review->status] ?? 'pill-neutral' }} shrink-0">{{ __('reviews.admin.filters.' . $review->status) }}</span>
                            </div>
                            <div class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-1 text-sm text-primary-800/70">
                                <span class="text-base leading-none text-oud-400" dir="ltr" role="img" aria-label="{{ trans_choice('reviews.stars', $review->rating, ['count' => $review->rating]) }}">{{ str_repeat('★', $review->rating) }}<span class="text-sand-300">{{ str_repeat('★', 5 - $review->rating) }}</span></span>
                                <span class="text-primary-800/30" aria-hidden="true">·</span>
                                <bdi class="font-medium text-primary-800">{{ $review->author_name }}</bdi>
                            </div>
                        </div>
                    </header>

                    <div class="mx-5 mt-4 flex-1 whitespace-pre-line rounded-xl bg-sand-50 p-4 text-sm leading-relaxed text-primary-800 {{ $review->comment ? '' : 'italic text-primary-800/50' }}" dir="auto">{{ $review->comment ?: __('reviews.admin.no_comment') }}</div>
                    @if ($review->ai_flag && $review->ai_flag !== 'ok')
                        <p class="mx-5 mt-2 flex items-start gap-2 rounded-xl bg-amber-50 px-3 py-2 text-xs text-amber-900">
                            @include('admin.partials.icon', ['name' => 'sparkles', 'class' => 'mt-0.5 h-3.5 w-3.5 shrink-0'])
                            <span><strong class="font-semibold">{{ __('ai_tools.reviews.flags.' . $review->ai_flag) }}</strong>@if ($reason = \App\Support\Ai\Ai::text($review->ai_reason)): {{ $reason }}@endif</span>
                        </p>
                    @elseif ($review->ai_flag === 'ok' && $review->status === 'pending')
                        <p class="mx-5 mt-2 inline-flex items-center gap-1.5 self-start text-xs text-emerald-700">
                            @include('admin.partials.icon', ['name' => 'check', 'class' => 'h-3.5 w-3.5'])
                            {{ __('ai_tools.reviews.looks_fine') }}
                        </p>
                    @endif

                    <footer class="mt-4 flex flex-wrap items-center gap-2 border-t border-primary-800/[0.06] px-5 py-3">
                        <div class="me-auto min-w-0 text-xs text-primary-800/50">
                            <time datetime="{{ $review->created_at->toIso8601String() }}">{{ $review->created_at->copy()->locale(app()->getLocale())->isoFormat('D MMMM YYYY, HH:mm') }}</time>
                            @if ($review->order)
                                <span aria-hidden="true">·</span>
                                @if (auth()->user()->canManage('orders'))
                                    <a href="{{ r('admin.orders.show', $review->order) }}" class="underline underline-offset-2 hover:text-accent-500">{{ __('reviews.admin.order') }} #{{ $review->order->number }}</a>
                                @else
                                    {{ __('reviews.admin.order') }} #{{ $review->order->number }}
                                @endif
                            @endif
                        </div>

                        @if ($review->status !== 'approved')
                            <form method="POST" action="{{ r('admin.reviews.update', $review) }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="status" value="approved">
                                <button type="submit" class="btn-accent btn-sm !h-9 !px-4">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg>
                                    {{ __('reviews.admin.approve') }}
                                </button>
                            </form>
                        @endif
                        @if ($review->status !== 'rejected')
                            <form method="POST" action="{{ r('admin.reviews.update', $review) }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="status" value="rejected">
                                <button type="submit" class="btn-ghost btn-sm !h-9 !px-4 border border-primary-800/10">{{ __('reviews.admin.reject') }}</button>
                            </form>
                        @endif
                        <form method="POST" action="{{ r('admin.reviews.destroy', $review) }}" onsubmit="return confirm(@js(__('reviews.admin.delete_confirm')))">
                            @csrf @method('DELETE')
                            <button type="submit" class="icon-btn-danger" title="{{ __('reviews.admin.delete') }}">
                                <span class="sr-only">{{ __('reviews.admin.delete') }}</span>
                                @include('admin.partials.icon', ['name' => 'trash', 'class' => 'h-4 w-4'])
                            </button>
                        </form>
                    </footer>
                </article>
            @endforeach
        </div>

        @if ($reviews->hasPages())
            <div>{{ $reviews->links() }}</div>
        @endif
    @else
        <div class="admin-card empty-state">
            <span class="stat-icon text-oud-500">@include('admin.partials.icon', ['name' => 'star', 'class' => 'h-5 w-5'])</span>
            <p class="text-sm">{{ __('reviews.admin.empty') }}</p>
        </div>
    @endif
</div>
@endsection
