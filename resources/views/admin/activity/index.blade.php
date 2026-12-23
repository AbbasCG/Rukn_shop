@extends('layouts.admin', ['title' => __('staff.activity.title')])

@section('content')
@php
    $field = fn (string $key) => \Illuminate\Support\Facades\Lang::has('staff.fields.' . $key) ? __('staff.fields.' . $key) : str_replace('_', ' ', $key);
    $type = fn (string $key) => \Illuminate\Support\Facades\Lang::has('staff.types.' . $key) ? __('staff.types.' . $key) : $key;
    // Translate stored codes where the shop already has words for them.
    $show = function ($value, string $key) {
        if ($value === null || $value === '') {
            return '—';
        }
        if (is_bool($value) || (in_array($key, ['is_active', 'is_read', 'is_primary'], true) && in_array((string) $value, ['0', '1'], true))) {
            return $value ? __('staff.activity.yes') : __('staff.activity.no');
        }
        $lookup = match ($key) {
            'status' => 'orders.status.' . $value,
            'role' => 'staff.roles.' . $value,
            default => null,
        };
        if ($lookup && \Illuminate\Support\Facades\Lang::has($lookup)) {
            return __($lookup);
        }
        if ($key === 'permissions') {
            return collect(explode(', ', (string) $value))->map(fn ($p) => \Illuminate\Support\Facades\Lang::has('staff.permissions.' . $p) ? __('staff.permissions.' . $p) : $p)->join(app()->getLocale() === 'ar' ? '، ' : ', ');
        }

        return (string) $value;
    };

    $locale = app()->getLocale();
    $actionTone = fn (string $action) => match ($action) {
        'created' => 'pill-success',
        'deleted' => 'pill-danger',
        default => 'pill-info',
    };
    $actionIcon = fn (string $action) => match ($action) {
        'created' => 'plus',
        'deleted' => 'trash',
        default => 'pencil',
    };

    // Link to the changed item when it still has a page in the admin panel.
    $productSlugs = \App\Models\Product::whereIn('id', $activities->getCollection()->where('subject_type', 'product')->pluck('subject_id')->filter()->unique())->pluck('slug', 'id');
    $subjectUrl = function ($activity) use ($productSlugs) {
        if ($activity->action === 'deleted') {
            return null;
        }
        $id = $activity->subject_id;

        return match ($activity->subject_type) {
            'order' => $id ? r('admin.orders.show', $id) : null,
            'product' => isset($productSlugs[$id]) ? r('admin.products.edit', $productSlugs[$id]) : null,
            'category' => $id ? r('admin.categories.edit', $id) : null,
            'coupon' => $id ? r('admin.coupons.edit', $id) : null,
            'newsletter' => $id ? r('admin.newsletters.edit', $id) : null,
            'user' => $id ? r('admin.users.edit', $id) : null,
            'size_guide' => r('admin.size-guide.edit'),
            'settings' => r('admin.settings.edit'),
            'review' => r('admin.reviews.index'),
            'message' => r('admin.messages.index'),
            default => null,
        };
    };
    $avatarTones = ['bg-accent-50 text-accent-600', 'bg-oud-300/25 text-oud-600', 'bg-sky-50 text-sky-700', 'bg-emerald-50 text-emerald-700', 'bg-sand-100 text-primary-800'];
    $filtered = request()->filled('user') || request()->filled('type');
@endphp
<div class="admin-page !max-w-5xl">
    <div class="admin-header">
        <p class="admin-subtitle !mt-0">{{ __('staff.activity.subtitle') }}</p>
        <span class="pill pill-neutral">{{ trans_choice('admin_insights.activity.results', $activities->total(), ['count' => number_format($activities->total())]) }}</span>
    </div>

    <form method="GET" action="{{ r('admin.activity.index') }}" class="admin-toolbar md:!items-end">
        <div class="md:w-56">
            <label for="user" class="admin-label">{{ __('staff.activity.person') }}</label>
            <select id="user" name="user" class="admin-input">
                <option value="">{{ __('staff.activity.everyone') }}</option>
                @foreach ($people as $person)
                    <option value="{{ $person->id }}" @selected((string) request('user') === (string) $person->id)>{{ $person->name }} ({{ __('staff.roles.' . $person->role) }})</option>
                @endforeach
            </select>
        </div>
        <div class="md:w-56">
            <label for="type" class="admin-label">{{ __('staff.activity.what') }}</label>
            <select id="type" name="type" class="admin-input">
                <option value="">{{ __('staff.activity.everything') }}</option>
                @foreach ($types as $option)
                    <option value="{{ $option }}" @selected(request('type') === $option)>{{ ucfirst($type($option)) }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex gap-2">
            <button type="submit" class="btn-accent btn-sm">{{ __('staff.activity.filter') }}</button>
            @if ($filtered)
                <a href="{{ r('admin.activity.index') }}" class="btn-ghost btn-sm">{{ __('admin_insights.activity.reset') }}</a>
            @endif
        </div>
    </form>

    <section class="admin-card overflow-hidden">
        @if ($activities->isEmpty())
            <div class="empty-state">
                <span class="stat-icon">@include('admin.partials.icon', ['name' => 'clock', 'class' => 'h-5 w-5'])</span>
                <p class="text-sm">{{ $filtered ? __('admin_insights.activity.empty_filtered') : __('staff.activity.empty') }}</p>
            </div>
        @else
            <ol class="relative px-4 py-2 sm:px-6">
                @foreach ($activities as $activity)
                    @php
                        $name = $activity->user_name ?: __('admin_insights.activity.unknown');
                        $initial = mb_strtoupper(mb_substr($name, 0, 1));
                        $tone = $avatarTones[($activity->user_id ?? crc32($name)) % count($avatarTones)];
                        $url = $subjectUrl($activity);
                        $local = $activity->created_at->copy()->timezone('Europe/Amsterdam');
                    @endphp
                    <li class="relative flex gap-4 py-4">
                        @unless ($loop->last)
                            <span class="absolute start-[1.1875rem] top-14 bottom-0 w-px bg-primary-800/[0.08]" aria-hidden="true"></span>
                        @endunless
                        <span class="relative flex h-10 w-10 shrink-0 items-center justify-center rounded-full text-sm font-semibold ring-4 ring-white {{ $tone }}" aria-hidden="true">{{ $initial }}</span>
                        <article class="min-w-0 flex-1 space-y-2">
                            <div class="flex flex-wrap items-start justify-between gap-x-4 gap-y-1">
                                <div class="min-w-0 space-y-1.5">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="text-sm font-semibold text-primary-800"><bdi>{{ $name }}</bdi></span>
                                        <span class="pill {{ $actionTone($activity->action) }}">{{ ucfirst($type($activity->subject_type)) }}</span>
                                    </div>
                                    <p class="text-sm text-primary-800/80">
                                        {{ __('staff.activity.actions.' . $activity->action, ['what' => $type($activity->subject_type) . ($activity->subject_label ? ' ' . __('staff.activity.quote', ['label' => $activity->subject_label]) : '')]) }}
                                    </p>
                                </div>
                                <div class="flex shrink-0 items-center gap-1">
                                    <time datetime="{{ $activity->created_at->toIso8601String() }}" title="{{ $local->format('d-m-Y H:i') }}" class="text-xs text-primary-800/50">
                                        {{ $activity->created_at->copy()->locale($locale)->diffForHumans() }}
                                        <span class="sr-only">({{ $local->format('d-m-Y H:i') }})</span>
                                    </time>
                                    @if ($url)
                                        <a href="{{ $url }}" class="icon-btn h-8 w-8" title="{{ __('admin_insights.activity.open') }}" aria-label="{{ __('admin_insights.activity.open') }}: {{ $activity->subject_label ?? $type($activity->subject_type) }}">
                                            <svg class="h-4 w-4 rtl:-scale-x-100" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 0 0 3 8.25v10.5A2.25 2.25 0 0 0 5.25 21h10.5A2.25 2.25 0 0 0 18 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25"/></svg>
                                        </a>
                                    @endif
                                </div>
                            </div>
                            @if (!empty($activity->changes))
                                <ul class="space-y-1 rounded-xl bg-sand-50 px-3 py-2.5 text-xs text-primary-800/80">
                                    @foreach ($activity->changes as $key => $change)
                                        <li class="break-words">
                                            <span class="font-medium text-primary-800">{{ $field($key) }}:</span>
                                            @if ($change === null)
                                                <span class="italic text-primary-800/60">{{ __('staff.activity.changed') }}</span>
                                            @else
                                                <bdi class="text-primary-800/50 line-through">{{ $show($change[0], $key) }}</bdi>
                                                <span aria-hidden="true" class="text-accent-500 rtl:hidden">→</span><span aria-hidden="true" class="hidden text-accent-500 rtl:inline">←</span><span class="sr-only">{{ __('staff.activity.to') }}</span>
                                                <bdi class="font-medium text-primary-800">{{ $show($change[1], $key) }}</bdi>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </article>
                    </li>
                @endforeach
            </ol>
        @endif
    </section>

    {{ $activities->links() }}
    <p class="flex items-center gap-2 text-xs text-primary-800/50">
        @include('admin.partials.icon', ['name' => 'clock', 'class' => 'h-4 w-4'])
        {{ __('staff.activity.kept') }}
    </p>
</div>
@endsection
