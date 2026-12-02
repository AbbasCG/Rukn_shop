@extends('layouts.admin', ['title' => __('ai_tools.hub.tool_seasons')])

@section('content')
<div class="admin-page" x-data="{ busy: false, error: '' }">
    <div class="admin-header">
        <div>
            <a href="{{ r('admin.ai.index') }}" class="inline-flex items-center gap-1.5 text-sm text-primary-800/60 transition hover:text-primary-800">
                @include('admin.partials.icon', ['name' => 'arrow-left', 'class' => 'h-4 w-4 rtl:rotate-180'])
                {{ __('ai_tools.hub.title') }}
            </a>
            <h1 class="admin-title mt-2">{{ __('ai_tools.hub.tool_seasons') }}</h1>
            <p class="admin-subtitle max-w-2xl">{{ __('ai_tools.seasons.subtitle') }}</p>
        </div>
        <button type="button" :disabled="busy" class="btn-accent btn-sm disabled:opacity-60"
                @click="busy = true; error = ''; fetch(@js(r('admin.ai.seasons.plan')), { method: 'POST', headers: { 'X-CSRF-TOKEN': @js(csrf_token()), Accept: 'application/json' } })
                    .then(async (r) => { const d = await r.json().catch(() => ({})); if (r.ok) { location.reload(); } else { error = d.message || @js(__('ai.writer.errors.failed')); busy = false; } })
                    .catch(() => { error = @js(__('ai.writer.errors.failed')); busy = false; })">
            @include('admin.partials.icon', ['name' => 'sparkles', 'class' => 'h-4 w-4'])
            <span x-text="busy ? @js(__('ai_tools.seasons.planning')) : @js($plan ? __('ai_tools.seasons.refresh') : __('ai_tools.seasons.make'))">{{ $plan ? __('ai_tools.seasons.refresh') : __('ai_tools.seasons.make') }}</span>
        </button>
    </div>
    <p x-show="error" x-text="error" x-cloak class="rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700"></p>

    @if ($plan)
        <p class="text-xs text-primary-800/50">{{ __('ai_tools.seasons.generated', ['date' => \Illuminate\Support\Carbon::parse($plan['generated_at'])->locale(app()->getLocale())->isoFormat('D MMMM YYYY')]) }}</p>
        <ol class="space-y-4">
            @foreach ($plan['items'] as $item)
                @php
                    $date = \Illuminate\Support\Carbon::parse($item['date']);
                    $days = (int) now()->startOfDay()->diffInDays($date, false);
                    $products = \App\Support\Ai\SeasonPlanner::products($item['product_ids']);
                @endphp
                <li class="admin-card">
                    <div class="admin-card-body grid gap-4 md:grid-cols-[9rem_1fr]">
                        <div class="rounded-2xl bg-sand-50 p-3 text-center">
                            <p class="font-heading text-2xl text-primary-800">{{ $date->locale(app()->getLocale())->isoFormat('D MMM') }}</p>
                            <p class="text-xs text-primary-800/55">{{ $item['approximate'] ? __('ai_tools.seasons.approximate') : $date->year }}</p>
                            <p class="mt-1 text-xs font-medium {{ $days <= 30 ? 'text-accent-600' : 'text-primary-800/55' }}">{{ trans_choice('ai_tools.seasons.in_days', max(0, $days), ['count' => max(0, $days)]) }}</p>
                        </div>
                        <div class="space-y-2 text-sm">
                            <h2 class="text-lg font-semibold text-primary-800">{{ $item['name'] }}</h2>
                            <p class="text-primary-800/70">{{ $item['why'] }}</p>
                            <p><span class="font-semibold text-primary-800">{{ __('ai_tools.seasons.idea') }}:</span> {{ $item['idea'] }}</p>
                            @if ($item['start_on'])
                                <p><span class="font-semibold text-primary-800">{{ __('ai_tools.seasons.start') }}:</span> {{ \Illuminate\Support\Carbon::parse($item['start_on'])->locale(app()->getLocale())->isoFormat('D MMMM') }}</p>
                            @endif
                            <p><span class="font-semibold text-primary-800">{{ __('ai_tools.seasons.subject') }}:</span> <span dir="auto">{{ $item['newsletter_subject'] }}</span></p>
                            @if ($products->count())
                                <p class="flex flex-wrap items-center gap-1.5">
                                    <span class="font-semibold text-primary-800">{{ __('ai_tools.seasons.products') }}:</span>
                                    @foreach ($products as $product)
                                        <a href="{{ r('admin.products.edit', $product) }}" class="pill pill-neutral hover:text-accent-600"><bdi>{{ $product->name }}</bdi></a>
                                    @endforeach
                                </p>
                            @endif
                            @if (auth()->user()->canManage('newsletter'))
                                <a href="{{ r('admin.newsletters.create') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-accent-600 hover:underline">
                                    @include('admin.partials.icon', ['name' => 'envelope', 'class' => 'h-4 w-4'])
                                    {{ __('ai_tools.seasons.newsletter') }}
                                </a>
                            @endif
                        </div>
                    </div>
                </li>
            @endforeach
        </ol>
        <p class="admin-help">{{ __('ai_tools.seasons.note') }}</p>
    @else
        <div class="admin-card"><div class="admin-card-body text-center text-sm text-primary-800/60">{{ __('ai_tools.seasons.empty') }}</div></div>
    @endif
</div>
@endsection
