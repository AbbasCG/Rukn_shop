@extends('layouts.admin', ['title' => __('newsletter.admin.title')])

@section('content')
@php
    $statusCounts = \App\Models\Newsletter::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
    $languageNames = ['nl' => 'Nederlands', 'en' => 'English', 'ar' => 'العربية'];
    $languageTotal = max(1, (int) $byLanguage->sum());
    $statusPill = ['draft' => 'pill-neutral', 'sending' => 'pill-warning', 'sent' => 'pill-success'];
@endphp
<div class="admin-page">
    <div class="admin-header">
        <div>
            <h1 class="admin-title">{{ __('newsletter.admin.title') }}</h1>
            <p class="admin-subtitle max-w-2xl">{{ __('newsletter.admin.subtitle') }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ r('admin.newsletters.export') }}" class="btn-ghost btn-sm border border-primary-800/10 bg-white">
                @include('admin.partials.icon', ['name' => 'download', 'class' => 'h-4 w-4'])
                {{ __('newsletter.admin.export') }}
            </a>
            <a href="{{ r('admin.newsletters.create') }}" class="btn-accent btn-sm">
                @include('admin.partials.icon', ['name' => 'plus', 'class' => 'h-4 w-4'])
                {{ __('newsletter.admin.new') }}
            </a>
        </div>
    </div>

    {{-- Stats --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4" data-reveal="up" data-reveal-stagger="60">
        <div class="stat-card">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="stat-label">{{ __('newsletter.admin.subscribers') }}</p>
                    <p class="stat-value">{{ number_format($active) }}</p>
                </div>
                <span class="stat-icon">@include('admin.partials.icon', ['name' => 'users', 'class' => 'h-5 w-5'])</span>
            </div>
            @if ($byLanguage->isNotEmpty())
                <div class="mt-4 space-y-1.5" aria-label="{{ __('admin_people.newsletters.by_language') }}">
                    <div class="flex h-2 overflow-hidden rounded-full bg-sand-100">
                        @foreach ($byLanguage as $language => $total)
                            <span @class(['h-full', 'bg-accent-400' => $language === 'nl', 'bg-oud-400' => $language === 'en', 'bg-primary-800' => $language === 'ar', 'bg-sand-300' => ! in_array($language, ['nl', 'en', 'ar'], true)])
                                  style="width: {{ round($total / $languageTotal * 100, 1) }}%" title="{{ strtoupper($language) }}: {{ $total }}"></span>
                        @endforeach
                    </div>
                    <p class="flex flex-wrap gap-x-3 text-xs text-primary-800/60">
                        @foreach ($byLanguage as $language => $total)
                            <span class="inline-flex items-center gap-1">
                                <span @class(['h-2 w-2 rounded-full', 'bg-accent-400' => $language === 'nl', 'bg-oud-400' => $language === 'en', 'bg-primary-800' => $language === 'ar', 'bg-sand-300' => ! in_array($language, ['nl', 'en', 'ar'], true)])></span>
                                {{ strtoupper($language) }}: {{ $total }}
                            </span>
                        @endforeach
                    </p>
                </div>
            @endif
        </div>
        <div class="stat-card">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="stat-label">{{ __('newsletter.admin.pending') }}</p>
                    <p class="stat-value">{{ number_format($pending) }}</p>
                </div>
                <span class="stat-icon">@include('admin.partials.icon', ['name' => 'clock', 'class' => 'h-5 w-5'])</span>
            </div>
        </div>
        <div class="stat-card">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="stat-label">{{ __('admin_people.newsletters.stat_sent') }}</p>
                    <p class="stat-value">{{ number_format((int) ($statusCounts['sent'] ?? 0)) }}</p>
                    <p class="mt-1 text-xs text-primary-800/50">{{ __('admin_people.newsletters.stat_drafts') }}: {{ (int) ($statusCounts['draft'] ?? 0) }}</p>
                </div>
                <span class="stat-icon">@include('admin.partials.icon', ['name' => 'paper-airplane', 'class' => 'h-5 w-5 rtl:-scale-x-100'])</span>
            </div>
        </div>
        <div class="stat-card flex flex-col justify-between gap-3 bg-sand-50">
            <p class="text-xs leading-relaxed text-primary-800/60">{{ __('newsletter.admin.limit', ['per_hour' => (int) config('shop.newsletter.per_hour')]) }}</p>
            <p class="text-xs leading-relaxed text-primary-800/60">{{ __('admin_people.newsletters.export_hint') }}</p>
        </div>
    </div>

    {{-- Campaigns --}}
    <div class="admin-card overflow-hidden">
        @if ($newsletters->count())
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>{{ __('newsletter.admin.subject') }}</th>
                            <th>{{ __('admin_people.newsletters.col_languages') }}</th>
                            <th>{{ __('newsletter.admin.status') }}</th>
                            <th>{{ __('admin_people.newsletters.col_progress') }}</th>
                            <th class="relative text-end"><span class="sr-only">{{ __('newsletter.admin.edit') }}</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($newsletters as $newsletter)
                            @php
                                $percent = $newsletter->recipients ? min(100, round($newsletter->sent_count / $newsletter->recipients * 100)) : 0;
                                $date = $newsletter->finished_at ?? $newsletter->started_at ?? $newsletter->updated_at;
                            @endphp
                            <tr>
                                <td>
                                    <a href="{{ r('admin.newsletters.edit', $newsletter) }}" class="block min-w-[14rem] font-medium text-primary-800 hover:text-accent-600">
                                        <bdi>{{ $newsletter->text('subject', app()->getLocale())[0] }}</bdi>
                                    </a>
                                    <span class="text-xs text-primary-800/50">{{ $date?->translatedFormat('j M Y H:i') }}</span>
                                </td>
                                <td>
                                    <div class="flex gap-1">
                                        @foreach (\App\Models\Newsletter::LANGUAGES as $language)
                                            @php $filled = filled($newsletter->subject[$language] ?? null); @endphp
                                            <span @class(['rounded-md px-1.5 py-0.5 text-[11px] font-semibold', 'bg-sand-100 text-primary-800/75' => $filled, 'bg-transparent text-primary-800/25 line-through' => ! $filled])
                                                  title="{{ $languageNames[$language] }}">{{ strtoupper($language) }}</span>
                                        @endforeach
                                    </div>
                                </td>
                                <td>
                                    <span class="pill {{ $statusPill[$newsletter->status] ?? 'pill-neutral' }}">{{ __('newsletter.admin.statuses.' . $newsletter->status) }}</span>
                                </td>
                                <td class="min-w-[10rem]">
                                    @if (! $newsletter->isDraft())
                                        <div class="flex items-center gap-2">
                                            <div class="h-1.5 w-24 overflow-hidden rounded-full bg-sand-100" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $percent }}">
                                                <div class="h-full rounded-full {{ $newsletter->status === 'sent' ? 'bg-emerald-500' : 'bg-amber-500' }}" style="width: {{ $percent }}%"></div>
                                            </div>
                                            <span class="whitespace-nowrap text-xs tabular-nums text-primary-800/65">{{ $newsletter->sent_count }} / {{ $newsletter->recipients }}</span>
                                        </div>
                                    @else
                                        <span class="text-primary-800/35">—</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <a href="{{ r('admin.newsletters.edit', $newsletter) }}" class="btn-ghost btn-sm h-8 whitespace-nowrap px-3">
                                        @include('admin.partials.icon', ['name' => $newsletter->isDraft() ? 'pencil' : 'eye', 'class' => 'h-4 w-4'])
                                        {{ $newsletter->isDraft() ? __('newsletter.admin.edit') : __('newsletter.admin.view') }}
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($newsletters->hasPages())
                <div class="border-t border-primary-800/[0.06] px-5 py-4">{{ $newsletters->links() }}</div>
            @endif
        @else
            <div class="empty-state">
                <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-sand-100 text-primary-800/50">
                    @include('admin.partials.icon', ['name' => 'envelope', 'class' => 'h-7 w-7'])
                </span>
                <p class="text-base font-semibold text-primary-800">{{ __('newsletter.admin.none') }}</p>
                <p class="max-w-sm text-sm">{{ __('admin_people.newsletters.empty_hint') }}</p>
                <a href="{{ r('admin.newsletters.create') }}" class="btn-accent btn-sm mt-2">{{ __('newsletter.admin.new') }}</a>
            </div>
        @endif
    </div>
</div>
@endsection
