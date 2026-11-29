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
    $gap = $slot > 6 ? 2 : 1;
    $barW = max(1, $slot - $gap);
    $radius = min(4, $barW / 2);
    $labelEvery = (int) ceil($n / ($daily ? 10 : 12));
    $y = fn ($v) => $top + $plotH - ($v / $axisMax) * $plotH;
    $bucketLabel = fn ($b) => $b['start']->copy()->locale($locale)->translatedFormat($daily ? 'j M' : 'M Y');
    $bucketLong = fn ($b) => $b['start']->copy()->locale($locale)->translatedFormat($daily ? 'l j F Y' : 'F Y');

    $changeBadge = function (?float $pct) {
        if ($pct === null) {
            return ['text' => __('visitors.no_comparison'), 'class' => 'text-primary-dark/50', 'icon' => ''];
        }
        $up = $pct >= 0;

        return [
            'text' => __('admin.reports.vs_previous', ['change' => ($up ? '+' : '−') . number_format(abs($pct), 1) . '%']),
            'class' => $up ? 'text-emerald-700' : 'text-red-700',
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
<div class="w-full max-w-7xl mx-auto space-y-6">
    <div>
        <h1 class="text-3xl font-bold text-primary-dark">{{ __('visitors.title') }}</h1>
        <p class="text-sm text-primary-dark/60 mt-1">{{ __('visitors.subtitle') }}</p>
    </div>

    {{-- Period --}}
    <form method="GET" action="{{ r('admin.visitors.index') }}" class="bg-white rounded-xl shadow p-4 flex flex-wrap items-end gap-3" x-data="{ range: @js($range) }">
        <div class="flex flex-wrap gap-2" role="radiogroup" aria-label="{{ __('admin.reports.period') }}">
            @foreach ($ranges as $option)
                <label class="cursor-pointer">
                    <input type="radio" name="range" value="{{ $option }}" x-model="range" class="sr-only peer"
                           @if ($option !== 'custom') onchange="this.form.submit()" @endif>
                    <span class="inline-block rounded-lg border px-3 py-1.5 text-sm font-medium border-primary-gray text-primary-dark peer-checked:bg-primary-dark peer-checked:text-white peer-checked:border-primary-dark peer-focus-visible:ring-2 peer-focus-visible:ring-primary-dark/30">{{ __('admin.reports.ranges.' . $option) }}</span>
                </label>
            @endforeach
        </div>
        <div class="flex flex-wrap items-end gap-2" x-show="range === 'custom'" x-cloak>
            <label class="text-xs text-primary-dark/70">{{ __('admin.reports.from') }}
                <input type="date" name="from" value="{{ $stats->from->toDateString() }}" class="block mt-1 rounded-lg border border-primary-gray px-3 py-1.5 text-sm">
            </label>
            <label class="text-xs text-primary-dark/70">{{ __('admin.reports.to') }}
                <input type="date" name="to" value="{{ $stats->to->toDateString() }}" class="block mt-1 rounded-lg border border-primary-gray px-3 py-1.5 text-sm">
            </label>
            <button type="submit" class="rounded-lg bg-primary-dark px-4 py-2 text-sm font-semibold text-white hover:bg-primary-dark/90">{{ __('admin.reports.show') }}</button>
        </div>
        <p class="w-full text-xs text-primary-dark/60">
            {{ $stats->from->copy()->locale($locale)->translatedFormat('j F Y') }} – {{ $stats->to->copy()->locale($locale)->translatedFormat('j F Y') }}
        </p>
        @if ($errors->any())
            <p class="w-full text-sm text-red-600">{{ $errors->first() }}</p>
        @endif
    </form>

    {{-- Headline figures --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        @foreach ([
            ['key' => 'visitors', 'label' => __('visitors.tiles.visitors'), 'value' => $num($totals['visitors'])],
            ['key' => 'views', 'label' => __('visitors.tiles.views'), 'value' => $num($totals['views'])],
            ['key' => 'conversion', 'label' => __('visitors.tiles.conversion'), 'value' => $totals['conversion'] === null ? '—' : $pct($totals['conversion'])],
        ] as $tile)
            @php $badge = $changeBadge($change[$tile['key']]); @endphp
            <div class="bg-white rounded-xl shadow p-5">
                <p class="text-sm font-medium text-primary-dark/60">{{ $tile['label'] }}</p>
                <p class="mt-2 text-3xl font-bold text-primary-dark" dir="ltr" style="text-align: start">{{ $tile['value'] }}</p>
                <p class="mt-1 text-xs font-medium {{ $badge['class'] }}"><span aria-hidden="true">{{ $badge['icon'] }}</span> {{ $badge['text'] }}</p>
            </div>
        @endforeach
    </div>

    {{-- Chart --}}
    <div class="bg-white rounded-xl shadow p-5">
        <h2 class="text-lg font-semibold text-primary-dark">{{ $daily ? __('visitors.chart_daily') : __('visitors.chart_monthly') }}</h2>
        @if ($totals['visitors'] === 0)
            <p class="mt-6 rounded-lg bg-primary-50 px-4 py-8 text-center text-sm text-primary-dark/70">{{ __('visitors.empty') }}</p>
        @else
            <div class="relative mt-4" x-data="{ tip: null }" @mouseleave="tip = null">
                <svg viewBox="0 0 {{ $W }} {{ $H }}" class="w-full h-auto" dir="ltr" role="img" aria-label="{{ $daily ? __('visitors.chart_daily') : __('visitors.chart_monthly') }}">
                    @for ($i = 0; $i <= 4; $i++)
                        @php $gy = $y($step * $i); @endphp
                        <line x1="{{ $left }}" x2="{{ $W - $right }}" y1="{{ $gy }}" y2="{{ $gy }}" stroke="#1F1D20" stroke-opacity="{{ $i === 0 ? 0.25 : 0.08 }}" stroke-width="1" />
                        <text x="{{ $left - 8 }}" y="{{ $gy + 4 }}" text-anchor="end" font-size="11" fill="#6B5F4E">{{ $num($step * $i) }}</text>
                    @endfor
                    @foreach ($buckets as $i => $b)
                        @php
                            $x = $left + $i * $slot + $gap / 2;
                            $barTop = $y($b['visitors']);
                        @endphp
                        @if ($b['visitors'] > 0)
                            <path d="M{{ $x }},{{ $top + $plotH }} V{{ $barTop + $radius }} Q{{ $x }},{{ $barTop }} {{ $x + $radius }},{{ $barTop }} H{{ $x + $barW - $radius }} Q{{ $x + $barW }},{{ $barTop }} {{ $x + $barW }},{{ $barTop + $radius }} V{{ $top + $plotH }} Z"
                                  fill="#1F1D20" :fill-opacity="tip !== null && tip !== {{ $i }} ? 0.45 : 1" />
                        @endif
                        <rect x="{{ $left + $i * $slot }}" y="{{ $top }}" width="{{ $slot }}" height="{{ $plotH }}" fill="transparent"
                              @mouseenter="tip = {{ $i }}" @focus="tip = {{ $i }}" tabindex="0">
                            <title>{{ $bucketLong($b) }}: {{ trans_choice('visitors.visitors_count', $b['visitors'], ['count' => $num($b['visitors'])]) }}</title>
                        </rect>
                        @if ($i % $labelEvery === 0)
                            <text x="{{ $left + $i * $slot + $slot / 2 }}" y="{{ $H - 8 }}" text-anchor="middle" font-size="11" fill="#6B5F4E">{{ $bucketLabel($b) }}</text>
                        @endif
                    @endforeach
                </svg>
                @foreach ($buckets as $i => $b)
                    <div x-show="tip === {{ $i }}" x-cloak
                         class="pointer-events-none absolute top-0 z-10 -translate-x-1/2 rounded-lg bg-primary-dark px-3 py-2 text-xs text-white shadow-lg whitespace-nowrap"
                         style="left: {{ round((($left + $i * $slot + $slot / 2) / $W) * 100, 2) }}%">
                        <p class="font-semibold">{{ $bucketLong($b) }}</p>
                        <p>{{ trans_choice('visitors.visitors_count', $b['visitors'], ['count' => $num($b['visitors'])]) }} · {{ trans_choice('visitors.views_count', $b['views'], ['count' => $num($b['views'])]) }}</p>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- From visit to order --}}
    <div class="bg-white rounded-xl shadow p-5">
        <h2 class="text-lg font-semibold text-primary-dark">{{ __('visitors.funnel.title') }}</h2>
        <p class="text-xs text-primary-dark/60 mt-1">{{ __('visitors.funnel.help') }}</p>
        <ol class="mt-4 space-y-3">
            @foreach ($data['funnel'] as $step => $figures)
                <li>
                    <div class="flex items-baseline justify-between gap-3 text-sm">
                        <span class="font-medium text-primary-dark">{{ __('visitors.funnel.' . $step) }}</span>
                        <span class="text-primary-dark/70"><span class="font-semibold text-primary-dark">{{ $num($figures['count']) }}</span> · <bdi dir="ltr">{{ $pct($figures['percent']) }}</bdi></span>
                    </div>
                    <div class="mt-1 h-2.5 rounded-full bg-primary-gray/60 overflow-hidden">
                        <div class="h-full rounded-full bg-primary-dark" style="width: {{ min(100, $figures['percent']) }}%"></div>
                    </div>
                </li>
            @endforeach
        </ol>
    </div>

    {{-- Tables --}}
    @php
        $tables = [
            ['title' => __('visitors.sources'), 'rows' => $data['sources'], 'name' => fn ($r) => $label('source', $r['key']), 'extra' => $data['direct'] > 0 ? ['name' => __('visitors.values.source.direct'), 'visitors' => $data['direct']] : null, 'help' => __('visitors.sources_help')],
            ['title' => __('visitors.campaigns'), 'rows' => $data['campaigns'], 'name' => fn ($r) => $r['key'], 'help' => __('visitors.campaigns_help')],
            ['title' => __('visitors.products'), 'rows' => $data['products'], 'name' => fn ($r) => $r['name']],
            ['title' => __('visitors.pages'), 'rows' => $data['pages'], 'name' => fn ($r) => $r['key'], 'views' => true, 'ltr' => true],
            ['title' => __('visitors.devices'), 'rows' => $data['devices'], 'name' => fn ($r) => $label('device', $r['key'])],
            ['title' => __('visitors.languages'), 'rows' => $data['locales'], 'name' => fn ($r) => $label('locale', $r['key'])],
            ['title' => __('visitors.countries'), 'rows' => $data['countries'], 'name' => fn ($r) => $countryName($r['key']), 'help' => $hasGeoIp ? null : __('visitors.no_geoip')],
        ];
    @endphp
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        @foreach ($tables as $table)
            @php
                $rows = $table['rows'];
                $max = max(1, (int) collect($rows)->max('visitors'), (int) ($table['extra']['visitors'] ?? 0));
            @endphp
            <section class="bg-white rounded-xl shadow p-5">
                <div class="flex items-baseline justify-between gap-3">
                    <h2 class="text-lg font-semibold text-primary-dark">{{ $table['title'] }}</h2>
                    <span class="text-xs text-primary-dark/60">{{ __('visitors.tiles.visitors') }}{{ !empty($table['views']) ? ' · ' . __('visitors.tiles.views') : '' }}</span>
                </div>
                @if (!empty($table['help']))
                    <p class="mt-1 text-xs text-primary-dark/60">{{ $table['help'] }}</p>
                @endif
                @if ($rows === [] && empty($table['extra']))
                    <p class="mt-4 text-sm text-primary-dark/60">{{ __('visitors.nothing') }}</p>
                @else
                    <ul class="mt-3 space-y-1.5">
                        @foreach (array_filter([...array_map(fn ($r) => ['name' => ($table['name'])($r), 'visitors' => $r['visitors'], 'views' => $r['views'] ?? null], $rows), $table['extra'] ?? null]) as $row)
                            <li class="relative rounded-md px-3 py-1.5 text-sm">
                                <span class="absolute inset-y-0 start-0 rounded-md bg-primary-dark/[0.07]" style="width: {{ round($row['visitors'] / $max * 100, 1) }}%" aria-hidden="true"></span>
                                <span class="relative flex items-baseline justify-between gap-3">
                                    <span class="truncate text-primary-dark" @if (!empty($table['ltr'])) dir="ltr" @endif>{{ $row['name'] }}</span>
                                    <span class="shrink-0 font-semibold text-primary-dark">{{ $num($row['visitors']) }}@if (!empty($table['views']) && $row['views'] !== null)<span class="font-normal text-primary-dark/60"> · {{ $num($row['views']) }}</span>@endif</span>
                                </span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        @endforeach
    </div>

    <div class="text-xs text-primary-dark/60 space-y-1">
        <p>{{ __('visitors.privacy_note') }}</p>
        @if ($hasGeoIp)
            <p><a href="https://db-ip.com" class="underline" rel="noopener" target="_blank">IP Geolocation by DB-IP</a></p>
        @endif
    </div>
</div>
@endsection
