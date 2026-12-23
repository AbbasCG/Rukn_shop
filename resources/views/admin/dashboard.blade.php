@extends('layouts.admin', ['title' => __('admin.dashboard.page_title')])

@php
    $me = auth()->user();
    $tz = \App\Support\SalesReport::TIMEZONE;
    $locale = app()->getLocale();
    $now = now($tz)->locale($locale);
    $canOrders = $me->canManage('orders');
    $canReports = $me->canManage('reports');
    $canProducts = $me->canManage('products');
    $canReviews = $me->canManage('reviews');
    $canMessages = $me->canManage('messages');

    $greeting = __('admin_shell.greeting_' . match (true) {
        $now->hour < 12 => 'morning',
        $now->hour < 18 => 'afternoon',
        default => 'evening',
    });

    // Things waiting for the person, only counted when they may act on them.
    $pendingReviews = $canReviews ? \App\Models\Review::pending()->count() : 0;
    $unreadMessages = $canMessages ? \App\Models\ContactMessage::unread()->count() : 0;
    $lowStockProducts = $canProducts ? \App\Models\Product::where('stock', '<', 5)->orderBy('stock')->limit(5)->get() : collect();
    $lowStockCount = $canProducts ? \App\Models\Product::where('stock', '<', 5)->count() : 0;
    $waiting = $pendingReviews + $unreadMessages + $lowStockCount;
    $ordersToday = $canOrders ? \App\Models\Order::where('created_at', '>=', $now->copy()->startOfDay()->utc())->count() : null;

    // Sales of the last 30 days, with the same definition as the reports page.
    if ($canReports) {
        [$salesFrom, $salesTo] = \App\Support\SalesReport::period('30d');
        $sales = (new \App\Support\SalesReport($salesFrom, $salesTo))->build();
        $completedOrderIds = \App\Models\Order::where('payment_status', 'paid')->pluck('id');
        $revenue = \App\Models\OrderItem::whereIn('order_id', $completedOrderIds)->sum(\DB::raw('price * quantity'));
    }

    $changeBadge = function (?float $pct) {
        if ($pct === null) {
            return null;
        }
        $up = $pct >= 0;

        return [
            'text' => __('admin.reports.vs_previous', ['change' => ($up ? '+' : '−') . number_format(abs($pct), 1) . '%']),
            'class' => $up ? 'text-emerald-700 bg-emerald-50' : 'text-red-700 bg-red-50',
            'icon' => $up ? '▲' : '▼',
        ];
    };

    $statusTone = fn (?string $status) => match ($status) {
        'pending' => 'pill-warning',
        'paid', 'processing' => 'pill-info',
        'shipped' => 'pill-accent',
        'delivered', 'completed' => 'pill-success',
        'cancelled' => 'pill-danger',
        default => 'pill-neutral',
    };
    $statusLabel = function (?string $status) {
        foreach (['orders.status.' . $status, 'admin.dashboard.statuses.' . $status] as $key) {
            if (\Illuminate\Support\Facades\Lang::has($key)) {
                return __($key);
            }
        }

        return ucfirst((string) $status);
    };
@endphp

@section('content')
<div class="admin-page">

@if ($me->isAdmin())
    {{-- Background email problems: only shown when there is something to do --}}
    @php
        $failedEmails = \App\Support\MailQueue::failedCount();
        $stuckEmails = \App\Support\MailQueue::stuckCount();
    @endphp
    @if ($failedEmails > 0)
        <div role="alert" class="flex flex-col gap-4 rounded-2xl border border-red-200 bg-red-50 p-5 text-sm text-red-800 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="font-semibold">{{ __('admin.mail_queue.failed_title', ['count' => $failedEmails]) }}</p>
                <p class="mt-1">{{ __('admin.mail_queue.failed_text') }}</p>
            </div>
            <div class="flex shrink-0 flex-wrap gap-2">
                <form method="POST" action="{{ r('admin.mail-queue.retry') }}">
                    @csrf
                    <button type="submit" class="btn-danger btn-sm">{{ __('admin.mail_queue.retry') }}</button>
                </form>
                <form method="POST" action="{{ r('admin.mail-queue.discard') }}" onsubmit="return confirm(@js(__('admin.mail_queue.discard_confirm')))">
                    @csrf
                    <button type="submit" class="btn-secondary btn-sm">{{ __('admin.mail_queue.discard') }}</button>
                </form>
            </div>
        </div>
    @endif
    @if ($stuckEmails > 0)
        <div role="alert" class="rounded-2xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-900">
            <p class="font-semibold">{{ __('admin.mail_queue.stuck_title', ['count' => $stuckEmails, 'minutes' => \App\Support\MailQueue::STUCK_AFTER_MINUTES]) }}</p>
            <p class="mt-1">{{ __('admin.mail_queue.stuck_text') }}</p>
        </div>
    @endif

    {{-- Setup not finished: shown until the shop is ready to sell --}}
    @if ($openSteps = \App\Support\ShopSettings::openSteps())
        <div class="flex flex-col gap-4 rounded-2xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-900 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="font-semibold">{{ trans_choice('settings.checklist.open', $openSteps, ['count' => $openSteps]) }}</p>
                <p class="mt-1">{{ __('settings.checklist.dashboard_text') }}</p>
            </div>
            <a href="{{ r('admin.settings.edit') }}" class="btn-secondary btn-sm shrink-0">{{ __('settings.checklist.dashboard_link') }}</a>
        </div>
    @endif
@endif

    {{-- Greeting band --}}
    <section class="relative overflow-hidden rounded-2xl bg-primary-900 px-6 py-7 text-primary-50 shadow-soft sm:px-8">
        <div class="pattern-star pointer-events-none absolute inset-0 opacity-20" aria-hidden="true"></div>
        <div class="pointer-events-none absolute -top-20 end-0 h-56 w-56 rounded-full bg-accent-400/25 blur-3xl" aria-hidden="true"></div>
        <div class="relative flex flex-col gap-5 md:flex-row md:items-end md:justify-between">
            <div class="min-w-0">
                <p class="text-xs font-medium text-oud-300">{{ $now->translatedFormat('l j F Y') }}</p>
                <h2 class="mt-2 font-heading text-2xl text-white md:text-3xl">{{ __('admin_insights.dashboard.greeting', ['greeting' => $greeting, 'name' => $me->name]) }}</h2>
                <p class="mt-2 max-w-xl text-sm text-white/70">
                    @if ($ordersToday !== null)
                        {{ trans_choice('admin_insights.dashboard.summary_today', $ordersToday, ['count' => $ordersToday]) }}
                    @endif
                    @if ($canReviews || $canMessages || $canProducts)
                        {{ trans_choice('admin_insights.dashboard.summary_attention', $waiting, ['count' => $waiting]) }}
                    @endif
                    @if ($ordersToday === null && !($canReviews || $canMessages || $canProducts))
                        {{ __('admin_insights.dashboard.summary_quiet') }}
                    @endif
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                @if ($canOrders)
                    <a href="{{ r('admin.orders.index') }}" class="inline-flex items-center gap-2 rounded-xl bg-white/10 px-3.5 py-2 text-sm font-medium text-white transition hover:bg-white/20">
                        @include('admin.partials.icon', ['name' => 'shopping-bag', 'class' => 'h-4 w-4'])
                        {{ __('admin_insights.dashboard.orders_link') }}
                    </a>
                @endif
                @if ($canReports)
                    <a href="{{ r('admin.reports.index') }}" class="inline-flex items-center gap-2 rounded-xl bg-accent-400 px-3.5 py-2 text-sm font-medium text-white transition hover:bg-accent-500">
                        @include('admin.partials.icon', ['name' => 'chart-bar', 'class' => 'h-4 w-4'])
                        {{ __('admin_insights.dashboard.reports_link') }}
                    </a>
                @endif
            </div>
        </div>
    </section>

    {{-- KPI cards --}}
    @php
        $cards = [];
        if ($canReports) {
            $cards[] = ['label' => __('admin_insights.dashboard.sales_30d'), 'value' => money($sales['totals']['revenue']), 'icon' => 'arrow-trend', 'badge' => $changeBadge($sales['change']['revenue']), 'note' => $sales['change']['revenue'] === null ? __('admin.reports.no_comparison') : null];
            $cards[] = ['label' => __('admin_insights.dashboard.orders_30d'), 'value' => number_format($sales['totals']['orders']), 'icon' => 'shopping-bag', 'badge' => $changeBadge($sales['change']['orders']), 'note' => null];
            $cards[] = ['label' => __('admin.dashboard.cards.total_revenue'), 'value' => money($revenue), 'icon' => 'currency', 'badge' => null, 'note' => __('admin.dashboard.cards.from_paid_orders')];
        }
        if ($canOrders) {
            $cards[] = ['label' => __('admin.dashboard.cards.total_orders'), 'value' => number_format(\App\Models\Order::count()), 'icon' => 'truck', 'badge' => null, 'note' => __('admin.dashboard.cards.all_time')];
        }
        $cards[] = ['label' => __('admin.dashboard.cards.total_products'), 'value' => number_format(\App\Models\Product::count()), 'icon' => 'archive-box', 'badge' => null, 'note' => __('admin.dashboard.cards.in_inventory')];
        $cards[] = ['label' => __('admin.dashboard.cards.total_categories'), 'value' => number_format(\App\Models\Category::count()), 'icon' => 'squares', 'badge' => null, 'note' => __('admin.dashboard.cards.active_categories')];
    @endphp
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3" data-reveal="up" data-reveal-stagger="60">
        @foreach ($cards as $card)
            <div class="stat-card">
                <div class="flex items-start justify-between gap-3">
                    <p class="stat-label">{{ $card['label'] }}</p>
                    <span class="stat-icon shrink-0">@include('admin.partials.icon', ['name' => $card['icon'], 'class' => 'h-5 w-5'])</span>
                </div>
                <p class="stat-value" dir="ltr" style="text-align: start">{{ $card['value'] }}</p>
                <div class="mt-2 flex flex-wrap items-center gap-2 text-xs">
                    @if ($card['badge'])
                        <span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 font-medium {{ $card['badge']['class'] }}"><span aria-hidden="true">{{ $card['badge']['icon'] }}</span> {{ $card['badge']['text'] }}</span>
                    @endif
                    @if ($card['note'])
                        <span class="text-primary-800/50">{{ $card['note'] }}</span>
                    @endif
                </div>
            </div>
        @endforeach
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        {{-- Sales chart --}}
        @if ($canReports)
            @php
                $buckets = $sales['buckets'];
                $W = 800; $H = 260; $left = 60; $right = 12; $top = 16; $bottom = 30;
                $plotW = $W - $left - $right; $plotH = $H - $top - $bottom;
                $maxValue = max(1.0, (float) collect($buckets)->max('revenue'));
                $magnitude = 10 ** floor(log10($maxValue / 4));
                $step = collect([1, 1.5, 2, 2.5, 3, 4, 5, 6, 8, 10])->map(fn ($m) => $m * $magnitude)->first(fn ($s) => $s * 4 >= $maxValue);
                $axisMax = $step * 4;
                $n = max(1, count($buckets));
                $dx = $n > 1 ? $plotW / ($n - 1) : 0;
                $px = fn ($i) => round($left + $i * $dx, 2);
                $py = fn ($v) => round($top + $plotH - ($v / $axisMax) * $plotH, 2);
                $line = collect($buckets)->map(fn ($b, $i) => ($i ? 'L' : 'M') . $px($i) . ',' . $py($b['revenue']))->join(' ');
                $area = $line . ' L' . $px($n - 1) . ',' . ($top + $plotH) . ' L' . $px(0) . ',' . ($top + $plotH) . ' Z';
                $best = collect($buckets)->sortByDesc('revenue')->first();
                $dayShort = fn ($b) => $b['start']->copy()->locale($locale)->translatedFormat('j M');
                $dayLong = fn ($b) => $b['start']->copy()->locale($locale)->translatedFormat('l j F');
            @endphp
            <section class="admin-card lg:col-span-2">
                <div class="admin-card-header">
                    <div>
                        <h2 class="admin-card-title">{{ __('admin_insights.dashboard.chart_title') }}</h2>
                        <p class="text-xs text-primary-800/50">{{ __('admin_insights.dashboard.chart_subtitle') }}</p>
                    </div>
                    <a href="{{ r('admin.reports.index') }}" class="btn-ghost btn-sm">
                        {{ __('admin_insights.dashboard.full_report') }}
                        <svg class="h-4 w-4 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m9 5 7 7-7 7"/></svg>
                    </a>
                </div>
                <div class="admin-card-body">
                    @if ($sales['totals']['orders'] === 0)
                        <div class="empty-state rounded-xl bg-sand-50 py-12">
                            <span class="stat-icon">@include('admin.partials.icon', ['name' => 'chart-bar', 'class' => 'h-5 w-5'])</span>
                            <p class="max-w-sm text-sm">{{ __('admin_insights.dashboard.chart_empty') }}</p>
                        </div>
                    @else
                        <dl class="mb-4 flex flex-wrap gap-x-8 gap-y-2 text-sm">
                            <div>
                                <dt class="text-xs text-primary-800/50">{{ __('admin_insights.dashboard.chart_total') }}</dt>
                                <dd class="font-semibold text-primary-800" dir="ltr" style="text-align: start">{{ money($sales['totals']['revenue']) }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-primary-800/50">{{ __('admin_insights.dashboard.chart_best_day') }}</dt>
                                <dd class="font-semibold text-primary-800">{{ $dayLong($best) }} · <bdi dir="ltr">{{ money($best['revenue']) }}</bdi></dd>
                            </div>
                        </dl>
                        <div class="relative" x-data="{ tip: null }" @mouseleave="tip = null">
                            <svg viewBox="0 0 {{ $W }} {{ $H }}" class="h-auto w-full" dir="ltr" role="img" aria-label="{{ __('admin_insights.dashboard.chart_title') }}">
                                <defs>
                                    <linearGradient id="dash-sales-fill" x1="0" y1="0" x2="0" y2="1">
                                        <stop offset="0%" stop-color="#D86945" stop-opacity="0.28" />
                                        <stop offset="100%" stop-color="#D86945" stop-opacity="0" />
                                    </linearGradient>
                                </defs>
                                @for ($i = 0; $i <= 4; $i++)
                                    @php $gy = $py($step * $i); @endphp
                                    <line x1="{{ $left }}" x2="{{ $W - $right }}" y1="{{ $gy }}" y2="{{ $gy }}" stroke="#1F1D20" stroke-opacity="{{ $i === 0 ? 0.2 : 0.06 }}" @if ($i > 0) stroke-dasharray="3 4" @endif />
                                    <text x="{{ $left - 10 }}" y="{{ $gy + 4 }}" text-anchor="end" font-size="11" fill="#8B8072">€{{ number_format($step * $i, $step < 1 ? 2 : 0, ',', '.') }}</text>
                                @endfor
                                <path d="{{ $area }}" fill="url(#dash-sales-fill)" />
                                <path d="{{ $line }}" fill="none" stroke="#D86945" stroke-width="2.25" stroke-linejoin="round" stroke-linecap="round" />
                                @foreach ($buckets as $i => $b)
                                    <line x1="{{ $px($i) }}" x2="{{ $px($i) }}" y1="{{ $top }}" y2="{{ $top + $plotH }}" stroke="#1F1D20" stroke-opacity="0.15" x-show="tip === {{ $i }}" style="display: none" />
                                    <circle cx="{{ $px($i) }}" cy="{{ $py($b['revenue']) }}" r="4.5" fill="#fff" stroke="#D86945" stroke-width="2" x-show="tip === {{ $i }}" style="display: none" />
                                    <rect x="{{ max($left, $px($i) - $dx / 2) }}" y="{{ $top }}" width="{{ max(4, $dx) }}" height="{{ $plotH }}" fill="transparent" tabindex="0"
                                          @mouseenter="tip = {{ $i }}" @focus="tip = {{ $i }}" @blur="tip = null">
                                        <title>{{ $dayLong($b) }}: {{ money($b['revenue']) }} · {{ trans_choice('admin.reports.orders_count', $b['orders'], ['count' => $b['orders']]) }}</title>
                                    </rect>
                                    @if ($i % 5 === 0 || $i === $n - 1)
                                        <text x="{{ $px($i) }}" y="{{ $H - 8 }}" text-anchor="{{ $i === 0 ? 'start' : ($i === $n - 1 ? 'end' : 'middle') }}" font-size="11" fill="#8B8072">{{ $dayShort($b) }}</text>
                                    @endif
                                @endforeach
                            </svg>
                            @foreach ($buckets as $i => $b)
                                <div x-show="tip === {{ $i }}" x-cloak
                                     class="pointer-events-none absolute top-0 z-10 whitespace-nowrap rounded-xl bg-primary-900 px-3 py-2 text-xs text-white shadow-lift {{ $i < $n / 2 ? '' : '-translate-x-full' }}"
                                     style="left: {{ round(($px($i) / $W) * 100, 2) }}%">
                                    <p class="font-semibold">{{ $dayLong($b) }}</p>
                                    <p class="text-white/80">{{ money($b['revenue']) }} · {{ trans_choice('admin.reports.orders_count', $b['orders'], ['count' => $b['orders']]) }}</p>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </section>
        @endif

        {{-- Needs attention + quick actions --}}
        <div class="space-y-6 {{ $canReports ? '' : 'lg:col-span-3 lg:grid lg:grid-cols-2 lg:gap-6 lg:space-y-0' }}">
            @if ($canReviews || $canMessages || $canProducts)
                <section class="admin-card">
                    <div class="admin-card-header">
                        <div>
                            <h2 class="admin-card-title">{{ __('admin_insights.dashboard.attention') }}</h2>
                            <p class="text-xs text-primary-800/50">{{ __('admin_insights.dashboard.attention_subtitle') }}</p>
                        </div>
                    </div>
                    <ul class="divide-y divide-primary-800/[0.05]">
                        @if ($canReviews)
                            <li>
                                <a href="{{ r('admin.reviews.index') }}" class="flex items-center gap-3 px-5 py-3.5 transition hover:bg-sand-50">
                                    <span class="stat-icon h-9 w-9 shrink-0 {{ $pendingReviews ? 'bg-oud-300/25 text-oud-600' : '' }}">@include('admin.partials.icon', ['name' => 'star', 'class' => 'h-4 w-4'])</span>
                                    <span class="flex-1 text-sm text-primary-800">{{ __('admin_insights.dashboard.pending_reviews') }}</span>
                                    <span class="pill {{ $pendingReviews ? 'pill-gold' : 'pill-neutral' }}">{{ $pendingReviews }}</span>
                                </a>
                            </li>
                        @endif
                        @if ($canMessages)
                            <li>
                                <a href="{{ r('admin.messages.index') }}" class="flex items-center gap-3 px-5 py-3.5 transition hover:bg-sand-50">
                                    <span class="stat-icon h-9 w-9 shrink-0 {{ $unreadMessages ? 'bg-accent-50 text-accent-600' : '' }}">@include('admin.partials.icon', ['name' => 'inbox', 'class' => 'h-4 w-4'])</span>
                                    <span class="flex-1 text-sm text-primary-800">{{ __('admin_insights.dashboard.unread_messages') }}</span>
                                    <span class="pill {{ $unreadMessages ? 'pill-accent' : 'pill-neutral' }}">{{ $unreadMessages }}</span>
                                </a>
                            </li>
                        @endif
                        @if ($canProducts)
                            <li class="px-5 py-3.5">
                                <div class="flex items-center gap-3">
                                    <span class="stat-icon h-9 w-9 shrink-0 {{ $lowStockCount ? 'bg-red-50 text-red-600' : '' }}">@include('admin.partials.icon', ['name' => 'archive-box', 'class' => 'h-4 w-4'])</span>
                                    <span class="flex-1">
                                        <span class="block text-sm text-primary-800">{{ __('admin.dashboard.low_stock.title') }}</span>
                                        <span class="block text-xs text-primary-800/50">{{ __('admin_insights.dashboard.low_stock_subtitle') }}</span>
                                    </span>
                                    <span class="pill {{ $lowStockCount ? 'pill-danger' : 'pill-success' }}">{{ $lowStockCount }}</span>
                                </div>
                                @if ($lowStockProducts->isNotEmpty())
                                    <ul class="mt-3 space-y-1.5">
                                        @foreach ($lowStockProducts as $product)
                                            <li>
                                                <a href="{{ r('admin.products.edit', $product) }}" class="flex items-center justify-between gap-3 rounded-lg px-2 py-1.5 text-sm transition hover:bg-sand-50">
                                                    <span class="truncate text-primary-800/80">{{ $product->name }}</span>
                                                    <span class="shrink-0 text-xs font-semibold {{ $product->stock <= 0 ? 'text-red-600' : ($product->stock <= 1 ? 'text-red-600' : 'text-amber-700') }}">
                                                        {{ $product->stock <= 0 ? __('admin_insights.dashboard.out_of_stock') : __('admin.dashboard.low_stock.items_left', ['count' => $product->stock]) }}
                                                    </span>
                                                </a>
                                            </li>
                                        @endforeach
                                    </ul>
                                @else
                                    <p class="mt-3 rounded-lg bg-emerald-50 px-3 py-2 text-xs text-emerald-700">{{ __('admin.dashboard.low_stock.all_well_stocked') }}</p>
                                @endif
                            </li>
                        @endif
                    </ul>
                </section>
            @endif

            @php
                $actions = array_values(array_filter([
                    $canProducts ? ['route' => 'admin.products.create', 'label' => __('admin.dashboard.quick_actions.add_new_product'), 'icon' => 'plus', 'primary' => true] : null,
                    $canProducts ? ['route' => 'admin.categories.create', 'label' => __('admin.dashboard.quick_actions.add_new_category'), 'icon' => 'squares'] : null,
                    $canOrders ? ['route' => 'admin.orders.index', 'label' => __('admin.dashboard.quick_actions.view_all_orders'), 'icon' => 'shopping-bag'] : null,
                    $me->isAdmin() ? ['route' => 'admin.users.create', 'label' => __('admin.dashboard.quick_actions.add_new_user'), 'icon' => 'users'] : null,
                    $canReports ? ['route' => 'admin.visitors.index', 'label' => __('admin_insights.dashboard.visitors_link'), 'icon' => 'eye'] : null,
                ]));
            @endphp
            @if ($actions !== [])
                <section class="admin-card">
                    <div class="admin-card-header">
                        <div>
                            <h2 class="admin-card-title">{{ __('admin.dashboard.quick_actions.title') }}</h2>
                            <p class="text-xs text-primary-800/50">{{ __('admin_insights.dashboard.quick_actions_hint') }}</p>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3 p-4">
                        @foreach ($actions as $action)
                            <a href="{{ r($action['route']) }}"
                               class="group flex flex-col gap-3 rounded-xl border p-3.5 text-sm font-medium transition hover:-translate-y-0.5 hover:shadow-soft {{ !empty($action['primary']) ? 'border-accent-400 bg-accent-400 text-white hover:bg-accent-500' : 'border-primary-800/[0.08] bg-sand-50 text-primary-800 hover:border-accent-300 hover:bg-white' }}">
                                <span class="flex h-8 w-8 items-center justify-center rounded-lg {{ !empty($action['primary']) ? 'bg-white/20' : 'bg-white text-accent-500 shadow-sm' }}">
                                    @include('admin.partials.icon', ['name' => $action['icon'], 'class' => 'h-4 w-4'])
                                </span>
                                <span class="leading-snug">{{ $action['label'] }}</span>
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif
        </div>
    </div>

@if ($canOrders)
    {{-- Recent orders --}}
    @php $recentOrders = \App\Models\Order::with('user')->latest()->limit(6)->get(); @endphp
    <section class="admin-card overflow-hidden">
        <div class="admin-card-header">
            <div>
                <h2 class="admin-card-title">{{ __('admin.dashboard.recent_orders.title') }}</h2>
                <p class="text-xs text-primary-800/50">{{ __('admin.dashboard.recent_orders.subtitle') }}</p>
            </div>
            <a href="{{ r('admin.orders.index') }}" class="btn-ghost btn-sm">
                {{ __('admin_insights.dashboard.view_all') }}
                <svg class="h-4 w-4 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m9 5 7 7-7 7"/></svg>
            </a>
        </div>
        @if ($recentOrders->isNotEmpty())
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>{{ __('admin.dashboard.recent_orders.table.order_id') }}</th>
                            <th>{{ __('admin.dashboard.recent_orders.table.customer') }}</th>
                            <th>{{ __('admin.dashboard.recent_orders.table.status') }}</th>
                            <th>{{ __('admin.dashboard.recent_orders.table.date') }}</th>
                            <th class="!text-end">{{ __('admin.dashboard.recent_orders.table.total') }}</th>
                            <th><span class="sr-only">{{ __('admin.dashboard.recent_orders.table.action') }}</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($recentOrders as $order)
                            <tr>
                                <td class="whitespace-nowrap font-medium"><bdi dir="ltr">#{{ $order->number }}</bdi></td>
                                <td class="max-w-[14rem] truncate">{{ $order->name ?? $order->user?->name ?? __('admin.dashboard.recent_orders.guest') }}</td>
                                <td><span class="pill {{ $statusTone($order->status) }}">{{ $statusLabel($order->status) }}</span></td>
                                <td class="whitespace-nowrap text-primary-800/60" title="{{ $order->created_at->timezone($tz)->format('d-m-Y H:i') }}">{{ $order->created_at->copy()->locale($locale)->diffForHumans() }}</td>
                                <td class="whitespace-nowrap text-end font-semibold" dir="ltr">{{ money($order->total) }}</td>
                                <td class="text-end">
                                    <a href="{{ r('admin.orders.show', $order) }}" class="icon-btn" title="{{ __('admin.dashboard.recent_orders.view_action') }}" aria-label="{{ __('admin.dashboard.recent_orders.view_action') }} #{{ $order->number }}">
                                        @include('admin.partials.icon', ['name' => 'eye', 'class' => 'h-4 w-4'])
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="empty-state">
                <span class="stat-icon">@include('admin.partials.icon', ['name' => 'shopping-bag', 'class' => 'h-5 w-5'])</span>
                <p class="text-sm">{{ __('admin.dashboard.recent_orders.empty') }}</p>
            </div>
        @endif
    </section>
@endif
</div>
@endsection
