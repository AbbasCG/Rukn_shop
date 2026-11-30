@extends('layouts.admin', ['title' => __('feeds.admin.title')])

@section('content')
@php
    $feed = \App\Support\ProductFeed::products();
    $languages = ['nl' => 'Nederlands', 'en' => 'English', 'ar' => 'العربية'];
@endphp
<div class="admin-page max-w-5xl">
    <div class="admin-header">
        <div>
            <h1 class="admin-title">{{ __('feeds.admin.title') }}</h1>
            <p class="admin-subtitle">{{ __('feeds.admin.subtitle') }}</p>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2" data-reveal="up" data-reveal-stagger="60">
        <div class="stat-card">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="stat-label">{{ __('admin_catalog.feeds.in_feed') }}</p>
                    <p class="stat-value">{{ $feed['included']->count() }}</p>
                </div>
                <span class="stat-icon bg-emerald-50 text-emerald-700">@include('admin.partials.icon', ['name' => 'rss'])</span>
            </div>
        </div>
        <div class="stat-card">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="stat-label">{{ __('admin_catalog.feeds.without_photo') }}</p>
                    <p class="stat-value {{ $feed['without_photo']->isNotEmpty() ? 'text-amber-700' : '' }}">{{ $feed['without_photo']->count() }}</p>
                </div>
                <span class="stat-icon {{ $feed['without_photo']->isNotEmpty() ? 'bg-amber-50 text-amber-700' : '' }}">@include('admin.partials.icon', ['name' => 'photo'])</span>
            </div>
        </div>
    </div>

    <section class="admin-card">
        <div class="admin-card-header">
            <h2 class="admin-card-title">{{ __('feeds.admin.links') }}</h2>
            <span class="pill pill-success">{{ __('feeds.admin.count', ['count' => $feed['included']->count()]) }}</span>
        </div>
        <div class="divide-y divide-primary-800/[0.05]">
            @foreach ($languages as $code => $language)
                @php $url = route('feeds.products', ['locale' => $code]); @endphp
                <div class="flex flex-col gap-2 px-5 py-4 sm:flex-row sm:items-center sm:gap-4" x-data="{ copied: false }">
                    <span class="flex w-32 shrink-0 items-center gap-2 text-sm font-medium text-primary-800">
                        <span class="rounded bg-sand-100 px-1.5 py-0.5 text-[10px] font-semibold uppercase text-primary-800/60">{{ $code }}</span>
                        {{ $language }}
                    </span>
                    <div class="flex min-w-0 flex-1 items-center gap-1">
                        <label class="sr-only" for="feed-url-{{ $code }}">{{ $language }}</label>
                        <input id="feed-url-{{ $code }}" type="text" readonly value="{{ $url }}" dir="ltr" class="admin-input min-w-0 flex-1 bg-sand-50 font-mono text-xs" @focus="$el.select()">
                        <button type="button" class="icon-btn shrink-0" :class="copied ? 'text-emerald-600' : ''"
                                title="{{ __('feeds.admin.copy') }}" aria-label="{{ __('feeds.admin.copy') }}: {{ $language }}"
                                @click="navigator.clipboard.writeText(@js($url)); copied = true; setTimeout(() => copied = false, 1500)">
                            <span x-show="!copied">@include('admin.partials.icon', ['name' => 'clipboard', 'class' => 'h-4 w-4'])</span>
                            <span x-show="copied" x-cloak>@include('admin.partials.icon', ['name' => 'check', 'class' => 'h-4 w-4'])</span>
                            <span class="sr-only" x-show="copied" x-cloak aria-live="polite">{{ __('admin_catalog.feeds.copied') }}</span>
                        </button>
                        <a href="{{ $url }}" target="_blank" rel="noopener" class="icon-btn shrink-0" title="{{ __('feeds.admin.open') }}" aria-label="{{ __('feeds.admin.open') }}: {{ $language }}">
                            @include('admin.partials.icon', ['name' => 'external', 'class' => 'h-4 w-4'])
                        </a>
                    </div>
                </div>
            @endforeach
        </div>
        @if ($feed['without_photo']->isNotEmpty())
            <div class="flex items-start gap-3 border-t border-amber-200 bg-amber-50 px-5 py-4 text-sm text-amber-900">
                <span class="mt-0.5 shrink-0">@include('admin.partials.icon', ['name' => 'exclamation-triangle', 'class' => 'h-4 w-4'])</span>
                <p>
                    {{ __('feeds.admin.without_photo', ['count' => $feed['without_photo']->count()]) }}
                    {{ $feed['without_photo']->pluck('name')->take(10)->implode(', ') }}
                </p>
            </div>
        @endif
    </section>

    <div>
        <h2 class="mb-3 text-sm font-semibold text-primary-800/70">{{ __('admin_catalog.feeds.how_to') }}</h2>
        <div class="grid gap-6 md:grid-cols-2">
            <section class="admin-card">
                <div class="admin-card-header">
                    <h3 class="admin-card-title">Google Merchant Center</h3>
                </div>
                <ol class="admin-card-body space-y-3 text-sm leading-relaxed text-primary-800/80">
                    @foreach (__('feeds.admin.google_steps') as $step)
                        <li class="flex gap-3">
                            <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-sand-100 text-xs font-semibold text-primary-800/70">{{ $loop->iteration }}</span>
                            <span>{{ $step }}</span>
                        </li>
                    @endforeach
                </ol>
            </section>
            <section class="admin-card">
                <div class="admin-card-header">
                    <h3 class="admin-card-title">Instagram / Facebook (Meta)</h3>
                </div>
                <ol class="admin-card-body space-y-3 text-sm leading-relaxed text-primary-800/80">
                    @foreach (__('feeds.admin.meta_steps') as $step)
                        <li class="flex gap-3">
                            <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-sand-100 text-xs font-semibold text-primary-800/70">{{ $loop->iteration }}</span>
                            <span>{{ $step }}</span>
                        </li>
                    @endforeach
                </ol>
            </section>
        </div>
    </div>

    <p class="admin-help">{{ __('feeds.admin.notes') }}</p>
</div>
@endsection
