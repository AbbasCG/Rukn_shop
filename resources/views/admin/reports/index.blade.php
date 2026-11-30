@extends('layouts.admin', ['title' => __('admin.reports.title')])

@php
    $totals = $data['totals'];
    $change = $data['change'];
    $buckets = $data['buckets'];
    $daily = $report->isDaily();
    $tz = \App\Support\SalesReport::TIMEZONE;
    $locale = app()->getLocale();

    // ---- Chart geometry (one series: sales per day or month) ----
    $W = 800; $H = 260; $left = 64; $right = 8; $top = 12; $bottom = 28;
    $plotW = $W - $left - $right; $plotH = $H - $top - $bottom;
    $maxValue = max(1.0, (float) collect($buckets)->max('revenue'));
    // A "nice" axis maximum and four steps.
    $magnitude = 10 ** floor(log10($maxValue / 4));
    $step = collect([1, 1.5, 2, 2.5, 3, 4, 5, 6, 8, 10])->map(fn ($m) => $m * $magnitude)->first(fn ($s) => $s * 4 >= $maxValue);
    $axisMax = $step * 4;
    $n = max(1, count($buckets));
    $slot = $plotW / $n;
    $gap = $slot > 12 ? 4 : ($slot > 6 ? 2 : 1);   // surface gap between bars
    $barW = max(1, $slot - $gap);
    $radius = min(4, $barW / 2);                  // rounded data-end
    $labelEvery = (int) ceil($n / ($daily ? 10 : 12));
    $y = fn ($v) => $top + $plotH - ($v / $axisMax) * $plotH;
    $bestIndex = $totals['orders'] > 0 ? collect($buckets)->sortByDesc('revenue')->keys()->first() : null;

    $bucketLabel = fn ($b) => $daily
        ? $b['start']->copy()->locale($locale)->translatedFormat('j M')
        : $b['start']->copy()->locale($locale)->translatedFormat('M Y');
    $bucketLong = fn ($b) => $daily
        ? $b['start']->copy()->locale($locale)->translatedFormat('l j F Y')
        : $b['start']->copy()->locale($locale)->translatedFormat('F Y');

    $changeBadge = function (?float $pct) {
        if ($pct === null) {
            return ['text' => __('admin.reports.no_comparison'), 'class' => 'text-primary-800/50', 'icon' => ''];
        }
        $up = $pct >= 0;

        return [
            'text' => __('admin.reports.vs_previous', ['change' => ($up ? '+' : '−') . number_format(abs($pct), 1) . '%']),
            'class' => $up ? 'rounded-full bg-emerald-50 px-2 py-0.5 text-emerald-700' : 'rounded-full bg-red-50 px-2 py-0.5 text-red-700',
            'icon' => $up ? '▲' : '▼',
        ];
    };
@endphp

@section('content')
<div class="admin-page">
    <div class="admin-header">
        <p class="admin-subtitle !mt-0">{{ __('admin.reports.subtitle') }}</p>
        @if (auth()->user()->canManage('orders'))
            <a href="{{ r('admin.orders.export', ['from' => $report->from->toDateString(), 'to' => $report->to->toDateString(), 'status' => 'all']) }}" class="btn-secondary btn-sm shrink-0">
                @include('admin.partials.icon', ['name' => 'download', 'class' => 'h-4 w-4'])
                {{ __('admin.reports.export') }}
            </a>
        @endif
    </div>

    {{-- Period --}}
    <form method="GET" action="{{ r('admin.reports.index') }}" class="admin-toolbar md:flex-wrap" x-data="{ range: @js($range) }">
        <div class="max-w-full overflow-x-auto">
            <div class="segmented whitespace-nowrap" role="radiogroup" aria-label="{{ __('admin.reports.period') }}">
                @foreach ($ranges as $option)
                    <label class="cursor-pointer has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-accent-400/40 {{ $range === $option ? 'is-active' : '' }}" :class="range === @js($option) ? 'is-active' : ''">
                        <input type="radio" name="range" value="{{ $option }}" x-model="range" class="sr-only" @checked($range === $option)
                               @if ($option !== 'custom') onchange="this.form.submit()" @endif>
                        {{ __('admin.reports.ranges.' . $option) }}
                    </label>
                @endforeach
            </div>
        </div>
        <div class="flex flex-wrap items-end gap-2" x-show="range === 'custom'" x-cloak>
            <label class="text-xs text-primary-800/60">{{ __('admin.reports.from') }}
                <input type="date" name="from" value="{{ $report->from->toDateString() }}" class="admin-input mt-1 !py-1.5">
            </label>
            <label class="text-xs text-primary-800/60">{{ __('admin.reports.to') }}
                <input type="date" name="to" value="{{ $report->to->toDateString() }}" class="admin-input mt-1 !py-1.5">
            </label>
            <button type="submit" class="btn-accent btn-sm">{{ __('admin.reports.show') }}</button>
        </div>
        <p class="text-xs text-primary-800/50 md:ms-auto">
            <span class="font-medium text-primary-800/70">{{ $report->from->copy()->locale($locale)->translatedFormat('j F Y') }} – {{ $report->to->copy()->locale($locale)->translatedFormat('j F Y') }}</span>
            · {{ __('admin.reports.compared_with', ['from' => $report->previous()->from->copy()->locale($locale)->translatedFormat('j M Y'), 'to' => $report->previous()->to->copy()->locale($locale)->translatedFormat('j M Y')]) }}
        </p>
        @if ($errors->any())
            <p class="w-full text-sm text-red-600" role="alert">{{ $errors->first() }}</p>
        @endif
    </form>

    {{-- Headline figures --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3" data-reveal="up" data-reveal-stagger="60">
        @foreach ([
            ['key' => 'revenue', 'label' => __('admin.reports.tiles.revenue'), 'value' => money($totals['revenue']), 'icon' => 'currency'],
            ['key' => 'orders', 'label' => __('admin.reports.tiles.orders'), 'value' => number_format($totals['orders']), 'icon' => 'shopping-bag'],
            ['key' => 'average', 'label' => __('admin.reports.tiles.average'), 'value' => money($totals['average']), 'icon' => 'arrow-trend'],
        ] as $tile)
            @php $badge = $changeBadge($change[$tile['key']]); @endphp
            <div class="stat-card">
                <div class="flex items-start justify-between gap-3">
                    <p class="stat-label">{{ $tile['label'] }}</p>
                    <span class="stat-icon shrink-0">@include('admin.partials.icon', ['name' => $tile['icon'], 'class' => 'h-5 w-5'])</span>
                </div>
                <p class="stat-value" dir="ltr" style="text-align: start">{{ $tile['value'] }}</p>
                <p class="mt-2 text-xs font-medium"><span class="inline-flex items-center gap-1 {{ $badge['class'] }}"><span aria-hidden="true">{{ $badge['icon'] }}</span> {{ $badge['text'] }}</span></p>
            </div>
        @endforeach
    </div>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        {{-- Chart: sales per day (or month) --}}
        <section class="admin-card min-w-0 xl:col-span-2">
            <div class="admin-card-header">
                <div>
                    <h2 class="admin-card-title">{{ $daily ? __('admin.reports.chart_daily') : __('admin.reports.chart_monthly') }}</h2>
                    @if ($totals['orders'] > 0)
                        <p class="text-xs text-primary-800/50">{{ __('admin_insights.reports.chart_hint') }}</p>
                    @endif
                </div>
                @if ($bestIndex !== null)
                    <span class="pill pill-gold">{{ __('admin_insights.reports.best') }}: {{ $bucketLabel($buckets[$bestIndex]) }} · <bdi dir="ltr">{{ money($buckets[$bestIndex]['revenue']) }}</bdi></span>
                @endif
            </div>
            <div class="admin-card-body">
                @if ($totals['orders'] === 0)
                    <div class="empty-state rounded-xl bg-sand-50 py-12">
                        <span class="stat-icon">@include('admin.partials.icon', ['name' => 'chart-bar', 'class' => 'h-5 w-5'])</span>
                        <p class="text-sm">{{ __('admin.reports.empty') }}</p>
                    </div>
                @else
                    <div class="relative" x-data="{ tip: null }" @mouseleave="tip = null">
                        <svg viewBox="0 0 {{ $W }} {{ $H }}" class="h-auto w-full" dir="ltr" role="img" aria-label="{{ $daily ? __('admin.reports.chart_daily') : __('admin.reports.chart_monthly') }}">
                            {{-- Recessive grid and value axis --}}
                            @for ($i = 0; $i <= 4; $i++)
                                @php $gy = $y($step * $i); @endphp
                                <line x1="{{ $left }}" x2="{{ $W - $right }}" y1="{{ $gy }}" y2="{{ $gy }}" stroke="#1F1D20" stroke-opacity="{{ $i === 0 ? 0.2 : 0.06 }}" stroke-width="1" @if ($i > 0) stroke-dasharray="3 4" @endif />
                                <text x="{{ $left - 8 }}" y="{{ $gy + 4 }}" text-anchor="end" font-size="11" fill="#8B8072">€{{ number_format($step * $i, $step < 1 ? 2 : 0, ',', '.') }}</text>
                            @endfor

                            @foreach ($buckets as $i => $b)
                                @php
                                    $x = $left + $i * $slot + $gap / 2;
                                    $barTop = $y($b['revenue']);
                                @endphp
                                @if ($b['revenue'] > 0)
                                    {{-- Rounded at the data end, square on the baseline --}}
                                    <path d="M{{ $x }},{{ $top + $plotH }} V{{ $barTop + $radius }} Q{{ $x }},{{ $barTop }} {{ $x + $radius }},{{ $barTop }} H{{ $x + $barW - $radius }} Q{{ $x + $barW }},{{ $barTop }} {{ $x + $barW }},{{ $barTop + $radius }} V{{ $top + $plotH }} Z"
                                          fill="{{ $i === $bestIndex ? '#C34F2E' : '#D86945' }}" :fill-opacity="tip !== null && tip !== {{ $i }} ? 0.35 : 1" style="transition: fill-opacity .15s" />
                                @endif
                                {{-- Hit target: the whole column, bigger than the bar --}}
                                <rect x="{{ $left + $i * $slot }}" y="{{ $top }}" width="{{ $slot }}" height="{{ $plotH }}" fill="transparent"
                                      @mouseenter="tip = {{ $i }}" @focus="tip = {{ $i }}" @blur="tip = null" tabindex="0">
                                    <title>{{ $bucketLong($b) }}: {{ money($b['revenue']) }} · {{ trans_choice('admin.reports.orders_count', $b['orders'], ['count' => $b['orders']]) }}</title>
                                </rect>
                                @if ($i % $labelEvery === 0)
                                    <text x="{{ $left + $i * $slot + $slot / 2 }}" y="{{ $H - 8 }}" text-anchor="middle" font-size="11" fill="#8B8072">{{ $bucketLabel($b) }}</text>
                                @endif
                            @endforeach
                        </svg>

                        {{-- Tooltip --}}
                        @foreach ($buckets as $i => $b)
                            <div x-show="tip === {{ $i }}" x-cloak
                                 class="pointer-events-none absolute top-0 z-10 -translate-x-1/2 whitespace-nowrap rounded-xl bg-primary-900 px-3 py-2 text-xs text-white shadow-lift"
                                 style="left: {{ min(85, max(15, round((($left + $i * $slot + $slot / 2) / $W) * 100, 2))) }}%">
                                <p class="font-semibold">{{ $bucketLong($b) }}</p>
                                <p class="text-white/80">{{ money($b['revenue']) }} · {{ trans_choice('admin.reports.orders_count', $b['orders'], ['count' => $b['orders']]) }}</p>
                            </div>
                        @endforeach
                    </div>

                    {{-- The same figures as a table --}}
                    <details class="group mt-4 rounded-xl border border-primary-800/[0.06]">
                        <summary class="flex cursor-pointer list-none items-center justify-between gap-2 px-4 py-3 text-sm font-medium text-primary-800/80 hover:text-primary-800">
                            {{ __('admin.reports.as_table') }}
                            <svg class="h-4 w-4 transition group-open:rotate-180" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m19 9-7 7-7-7"/></svg>
                        </summary>
                        <div class="admin-table-wrap max-h-80 overflow-y-auto border-t border-primary-800/[0.06]">
                            <table class="admin-table">
                                <thead>
                                    <tr>
                                        <th>{{ $daily ? __('admin.reports.day') : __('admin.reports.month') }}</th>
                                        <th class="!text-end">{{ __('admin.reports.tiles.orders') }}</th>
                                        <th class="!text-end">{{ __('admin.reports.tiles.revenue') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach (array_reverse($buckets) as $b)
                                        <tr>
                                            <td class="whitespace-nowrap">{{ $bucketLong($b) }}</td>
                                            <td class="text-end">{{ $b['orders'] }}</td>
                                            <td class="whitespace-nowrap text-end font-medium" dir="ltr">{{ money($b['revenue']) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </details>
                @endif
            </div>
        </section>

        {{-- Breakdown --}}
        <section class="admin-card">
            <div class="admin-card-header">
                <div>
                    <h2 class="admin-card-title">{{ __('admin_insights.reports.breakdown') }}</h2>
                    <p class="text-xs text-primary-800/50">{{ __('admin_insights.reports.breakdown_subtitle') }}</p>
                </div>
            </div>
            <dl class="divide-y divide-primary-800/[0.05]">
                @foreach ([
                    ['label' => __('admin.reports.tiles.revenue'), 'value' => $totals['revenue'], 'strong' => true],
                    ['label' => __('admin.reports.tiles.excl_vat'), 'value' => $totals['excl_vat']],
                    ['label' => __('admin.reports.tiles.vat'), 'value' => $totals['vat']],
                    ['label' => __('admin.reports.tiles.shipping'), 'value' => $totals['shipping']],
                    ['label' => __('admin.reports.tiles.discounts'), 'value' => $totals['discounts']],
                    ['label' => __('admin.reports.tiles.refunds'), 'value' => $totals['refunds'], 'tone' => $totals['refunds'] > 0 ? 'text-red-700' : null],
                ] as $row)
                    <div class="flex items-baseline justify-between gap-4 px-5 py-3 text-sm">
                        <dt class="{{ !empty($row['strong']) ? 'font-semibold text-primary-800' : 'text-primary-800/70' }}">{{ $row['label'] }}</dt>
                        <dd class="whitespace-nowrap {{ !empty($row['strong']) ? 'font-heading text-lg text-primary-800' : 'font-medium ' . ($row['tone'] ?? 'text-primary-800') }}" dir="ltr">{{ money($row['value']) }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>
    </div>

    <p class="text-xs text-primary-800/50">{{ __('admin.reports.definition') }}</p>
</div>
@endsection
