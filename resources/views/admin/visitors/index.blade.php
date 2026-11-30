@extends('layouts.admin', ['title' => __('visitors.title')])

@php
    $totals = $data['totals'];
    $change = $data['change'];
    $buckets = $data['buckets'];
    $daily = $stats->isDaily();
    $locale = app()->getLocale();
    $nl = $locale === 'nl';
    $num = fn ($n) => number_format($n, 0, $nl ? ',' : '.', $nl ? '.' : ',');
    $pct = fn ($n) => number_format($n, 1, $nl ? ',' : '.', $nl ? '.' : ',') . '%';

    // ---- Chart geometry: visitors per day (or month) ----
    $W = 800; $H = 240; $left = 48; $right = 8; $top = 12; $bottom = 28;
    $plotW = $W - $left - $right; $plotH = $H - $top - $bottom;
    $maxValue = max(4, (int) collect($buckets)->max('visitors'));
    $magnitude = 10 ** floor(log10($maxValue / 4));
    $step = max(1, collect([1, 2, 2.5, 5, 10])->map(fn ($m) => $m * $magnitude)->first(fn ($s) => $s * 4 >= $maxValue && floor($s) == $s) ?? ceil($maxValue / 4));
    $axisMax = $step * 4;
    $n = max(1, count($buckets));
    $slot = $plotW / $n;
    $gap = $slot > 12 ? 4 : ($slot > 6 ? 2 : 1);
    $barW = max(1, $slot - $gap);
    $radius = min(4, $barW / 2);
    $labelEvery = (int) ceil($n / ($daily ? 10 : 12));
    $y = fn ($v) => $top + $plotH - ($v / $axisMax) * $plotH;
    $bucketLabel = fn ($b) => $b['start']->copy()->locale($locale)->translatedFormat($daily ? 'j M' : 'M Y');
    $bucketLong = fn ($b) => $b['start']->copy()->locale($locale)->translatedFormat($daily ? 'l j F Y' : 'F Y');

    $changeBadge = function (?float $pct) {
        if ($pct === null) {
            return ['text' => __('visitors.no_comparison'), 'class' => 'text-primary-800/50', 'icon' => ''];
        }
        $up = $pct >= 0;

        return [
            'text' => __('admin.reports.vs_previous', ['change' => ($up ? '+' : '−') . number_format(abs($pct), 1) . '%']),
            'class' => $up ? 'rounded-full bg-emerald-50 px-2 py-0.5 text-emerald-700' : 'rounded-full bg-red-50 px-2 py-0.5 text-red-700',
            'icon' => $up ? '▲' : '▼',
        ];
    };

    $countryName = function (string $code) use ($locale) {
        $name = class_exists(\Locale::class) ? \Locale::getDisplayRegion('-' . $code, $locale) : '';

        return $name !== '' && $name !== $code ? $name : $code;
    };
    $label = fn (string $group, string $key) => \Illuminate\Support\Facades\Lang::has("visitors.values.{$group}.{$key}") ? __("visitors.values.{$group}.{$key}") : $key;
@endphp

@section('content')
<div class="admin-page">
    <div class="admin-header">
        <p class="admin-subtitle !mt-0">{{ __('visitors.subtitle') }}</p>
    </div>

    {{-- Period --}}
    <form method="GET" action="{{ r('admin.visitors.index') }}" class="admin-toolbar md:flex-wrap" x-data="{ range: @js($range) }">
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
                <input type="date" name="from" value="{{ $stats->from->toDateString() }}" class="admin-input mt-1 !py-1.5">
            </label>
            <label class="text-xs text-primary-800/60">{{ __('admin.reports.to') }}
                <input type="date" name="to" value="{{ $stats->to->toDateString() }}" class="admin-input mt-1 !py-1.5">
            </label>
            <button type="submit" class="btn-accent btn-sm">{{ __('admin.reports.show') }}</button>
        </div>
        <p class="text-xs font-medium text-primary-800/60 md:ms-auto">
            {{ $stats->from->copy()->locale($locale)->translatedFormat('j F Y') }} – {{ $stats->to->copy()->locale($locale)->translatedFormat('j F Y') }}
        </p>
        @if ($errors->any())
            <p class="w-full text-sm text-red-600" role="alert">{{ $errors->first() }}</p>
        @endif
    </form>

    {{-- Headline figures --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3" data-reveal="up" data-reveal-stagger="60">
        @foreach ([
            ['key' => 'visitors', 'label' => __('visitors.tiles.visitors'), 'value' => $num($totals['visitors']), 'icon' => 'users'],
            ['key' => 'views', 'label' => __('visitors.tiles.views'), 'value' => $num($totals['views']), 'icon' => 'eye'],
            ['key' => 'conversion', 'label' => __('visitors.tiles.conversion'), 'value' => $totals['conversion'] === null ? '—' : $pct($totals['conversion']), 'icon' => 'shopping-bag'],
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

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-5">
        {{-- Chart --}}
        <section class="admin-card min-w-0 xl:col-span-3">
            <div class="admin-card-header">
                <div>
                    <h2 class="admin-card-title">{{ $daily ? __('visitors.chart_daily') : __('visitors.chart_monthly') }}</h2>
                    @if ($totals['visitors'] > 0)
                        <p class="text-xs text-primary-800/50">{{ __('admin_insights.visitors.chart_hint') }}</p>
                    @endif
                </div>
            </div>
            <div class="admin-card-body">
                @if ($totals['visitors'] === 0)
                    <div class="empty-state rounded-xl bg-sand-50 py-12">
                        <span class="stat-icon">@include('admin.partials.icon', ['name' => 'eye', 'class' => 'h-5 w-5'])</span>
                        <p class="text-sm">{{ __('visitors.empty') }}</p>
                    </div>
                @else
                    <div class="relative" x-data="{ tip: null }" @mouseleave="tip = null">
                        <svg viewBox="0 0 {{ $W }} {{ $H }}" class="h-auto w-full" dir="ltr" role="img" aria-label="{{ $daily ? __('visitors.chart_daily') : __('visitors.chart_monthly') }}">
                            @for ($i = 0; $i <= 4; $i++)
                                @php $gy = $y($step * $i); @endphp
                                <line x1="{{ $left }}" x2="{{ $W - $right }}" y1="{{ $gy }}" y2="{{ $gy }}" stroke="#1F1D20" stroke-opacity="{{ $i === 0 ? 0.2 : 0.06 }}" stroke-width="1" @if ($i > 0) stroke-dasharray="3 4" @endif />
                                <text x="{{ $left - 8 }}" y="{{ $gy + 4 }}" text-anchor="end" font-size="11" fill="#8B8072">{{ $num($step * $i) }}</text>
                            @endfor
                            @foreach ($buckets as $i => $b)
                                @php
                                    $x = $left + $i * $slot + $gap / 2;
                                    $barTop = $y($b['visitors']);
                                @endphp
                                @if ($b['visitors'] > 0)
                                    <path d="M{{ $x }},{{ $top + $plotH }} V{{ $barTop + $radius }} Q{{ $x }},{{ $barTop }} {{ $x + $radius }},{{ $barTop }} H{{ $x + $barW - $radius }} Q{{ $x + $barW }},{{ $barTop }} {{ $x + $barW }},{{ $barTop + $radius }} V{{ $top + $plotH }} Z"
                                          fill="#1F1D20" :fill-opacity="tip !== null && tip !== {{ $i }} ? 0.3 : 0.9" style="transition: fill-opacity .15s" />
                                @endif
                                <rect x="{{ $left + $i * $slot }}" y="{{ $top }}" width="{{ $slot }}" height="{{ $plotH }}" fill="transparent"
                                      @mouseenter="tip = {{ $i }}" @focus="tip = {{ $i }}" @blur="tip = null" tabindex="0">
                                    <title>{{ $bucketLong($b) }}: {{ trans_choice('visitors.visitors_count', $b['visitors'], ['count' => $num($b['visitors'])]) }}</title>
                                </rect>
                                @if ($i % $labelEvery === 0)
                                    <text x="{{ $left + $i * $slot + $slot / 2 }}" y="{{ $H - 8 }}" text-anchor="middle" font-size="11" fill="#8B8072">{{ $bucketLabel($b) }}</text>
                                @endif
                            @endforeach
                        </svg>
                        @foreach ($buckets as $i => $b)
                            <div x-show="tip === {{ $i }}" x-cloak
                                 class="pointer-events-none absolute top-0 z-10 -translate-x-1/2 whitespace-nowrap rounded-xl bg-primary-900 px-3 py-2 text-xs text-white shadow-lift"
                                 style="left: {{ min(85, max(15, round((($left + $i * $slot + $slot / 2) / $W) * 100, 2))) }}%">
                                <p class="font-semibold">{{ $bucketLong($b) }}</p>
                                <p class="text-white/80">{{ trans_choice('visitors.visitors_count', $b['visitors'], ['count' => $num($b['visitors'])]) }} · {{ trans_choice('visitors.views_count', $b['views'], ['count' => $num($b['views'])]) }}</p>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>

        {{-- From visit to order --}}
        <section class="admin-card xl:col-span-2">
            <div class="admin-card-header">
                <div>
                    <h2 class="admin-card-title">{{ __('visitors.funnel.title') }}</h2>
                    <p class="text-xs text-primary-800/50">{{ __('visitors.funnel.help') }}</p>
                </div>
            </div>
            <ol class="admin-card-body space-y-4">
                @php $previousCount = null; @endphp
                @foreach ($data['funnel'] as $funnelStep => $figures)
                    @php
                        $fromPrevious = $previousCount ? round($figures['count'] / $previousCount * 100, 1) : null;
                        $isLast = $loop->last;
                    @endphp
                    <li>
                        <div class="flex items-baseline justify-between gap-3 text-sm">
                            <span class="flex items-center gap-2 font-medium text-primary-800">
                                <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full text-[11px] font-semibold {{ $isLast ? 'bg-accent-400 text-white' : 'bg-sand-100 text-primary-800/70' }}">{{ $loop->iteration }}</span>
                                {{ __('visitors.funnel.' . $funnelStep) }}
                            </span>
                            <span class="shrink-0 font-semibold text-primary-800">{{ $num($figures['count']) }}</span>
                        </div>
                        <div class="mt-1.5 h-3 overflow-hidden rounded-full bg-sand-100" role="presentation">
                            <div class="h-full rounded-full {{ $isLast ? 'bg-accent-400' : 'bg-primary-800/80' }}" style="width: {{ min(100, $figures['percent']) }}%"></div>
                        </div>
                        <div class="mt-1 flex flex-wrap justify-between gap-x-3 text-xs text-primary-800/50">
                            <span><bdi dir="ltr" class="font-medium text-primary-800/70">{{ $pct($figures['percent']) }}</bdi> {{ __('admin_insights.visitors.of_visitors') }}</span>
                            @if ($fromPrevious !== null)
                                <span>{{ __('admin_insights.visitors.from_previous', ['pct' => $pct($fromPrevious)]) }}</span>
                            @endif
                        </div>
                    </li>
                    @php $previousCount = $figures['count']; @endphp
                @endforeach
            </ol>
        </section>
    </div>

    {{-- Tables --}}
    @php
        $tables = [
            ['title' => __('visitors.sources'), 'icon' => 'arrow-trend', 'rows' => $data['sources'], 'name' => fn ($r) => $label('source', $r['key']), 'extra' => $data['direct'] > 0 ? ['name' => __('visitors.values.source.direct'), 'visitors' => $data['direct']] : null, 'help' => __('visitors.sources_help')],
            ['title' => __('visitors.campaigns'), 'icon' => 'tag', 'rows' => $data['campaigns'], 'name' => fn ($r) => $r['key'], 'help' => __('visitors.campaigns_help')],
            ['title' => __('visitors.products'), 'icon' => 'archive-box', 'rows' => $data['products'], 'name' => fn ($r) => $r['name']],
            ['title' => __('visitors.pages'), 'icon' => 'squares', 'rows' => $data['pages'], 'name' => fn ($r) => $r['key'], 'views' => true, 'ltr' => true],
            ['title' => __('visitors.devices'), 'icon' => 'eye', 'rows' => $data['devices'], 'name' => fn ($r) => $label('device', $r['key'])],
            ['title' => __('visitors.languages'), 'icon' => 'envelope', 'rows' => $data['locales'], 'name' => fn ($r) => $label('locale', $r['key'])],
            ['title' => __('visitors.countries'), 'icon' => 'truck', 'rows' => $data['countries'], 'name' => fn ($r) => $countryName($r['key']), 'help' => $hasGeoIp ? null : __('visitors.no_geoip')],
        ];
    @endphp
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        @foreach ($tables as $table)
            @php
                $rows = array_values(array_filter([...array_map(fn ($r) => ['name' => ($table['name'])($r), 'visitors' => $r['visitors'], 'views' => $r['views'] ?? null], $table['rows']), $table['extra'] ?? null]));
                $max = max(1, (int) collect($rows)->max('visitors'));
                $sum = max(1, (int) $totals['visitors']);   // share of all visitors in the period
            @endphp
            <section class="admin-card min-w-0 overflow-hidden">
                <div class="admin-card-header">
                    <div class="flex min-w-0 items-start gap-3">
                        <span class="stat-icon h-8 w-8 shrink-0">@include('admin.partials.icon', ['name' => $table['icon'], 'class' => 'h-4 w-4'])</span>
                        <div class="min-w-0">
                            <h2 class="admin-card-title">{{ $table['title'] }}</h2>
                            @if (!empty($table['help']))
                                <p class="text-xs text-primary-800/50">{{ $table['help'] }}</p>
                            @endif
                        </div>
                    </div>
                </div>
                @if ($rows === [])
                    <div class="empty-state !py-10">
                        <p class="text-sm">{{ __('visitors.nothing') }}</p>
                    </div>
                @else
                    <div class="admin-table-wrap">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th class="w-full"><span class="sr-only">{{ $table['title'] }}</span></th>
                                    <th class="!text-end">{{ __('visitors.tiles.visitors') }}</th>
                                    @if (!empty($table['views']))
                                        <th class="!text-end">{{ __('visitors.tiles.views') }}</th>
                                    @else
                                        <th class="!text-end">{{ __('admin_insights.visitors.share') }}</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($rows as $row)
                                    <tr>
                                        <td class="max-w-0">
                                            <span class="block truncate" @if (!empty($table['ltr'])) dir="ltr" style="text-align: start" @endif title="{{ $row['name'] }}">{{ $row['name'] }}</span>
                                            <span class="mt-1 block h-1 rounded-full bg-sand-100" aria-hidden="true">
                                                <span class="block h-full rounded-full bg-accent-300" style="width: {{ round($row['visitors'] / $max * 100, 1) }}%"></span>
                                            </span>
                                        </td>
                                        <td class="whitespace-nowrap text-end font-semibold">{{ $num($row['visitors']) }}</td>
                                        @if (!empty($table['views']))
                                            <td class="whitespace-nowrap text-end text-primary-800/60">{{ $row['views'] !== null ? $num($row['views']) : '—' }}</td>
                                        @else
                                            <td class="whitespace-nowrap text-end text-primary-800/60"><bdi dir="ltr">{{ $pct($row['visitors'] / $sum * 100) }}</bdi></td>
                                        @endif
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        @endforeach
    </div>

    <div class="space-y-1 text-xs text-primary-800/50">
        <p class="flex items-start gap-2">
            @include('admin.partials.icon', ['name' => 'eye', 'class' => 'mt-0.5 h-4 w-4 shrink-0'])
            <span>{{ __('visitors.privacy_note') }}</span>
        </p>
        @if ($hasGeoIp)
            <p><a href="https://db-ip.com" class="underline hover:text-primary-800" rel="noopener" target="_blank">IP Geolocation by DB-IP</a></p>
        @endif
    </div>
</div>
@endsection
