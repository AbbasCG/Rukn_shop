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
@endphp
<div class="w-full max-w-5xl mx-auto space-y-6">
    <div>
        <h1 class="text-3xl font-bold text-primary-dark">{{ __('staff.activity.title') }}</h1>
        <p class="text-sm text-primary-dark/60 mt-1">{{ __('staff.activity.subtitle') }}</p>
    </div>

    <form method="GET" action="{{ r('admin.activity.index') }}" class="bg-white rounded-xl shadow p-4 flex flex-wrap items-end gap-4">
        <div>
            <label for="user" class="block text-sm font-medium text-primary-dark mb-1">{{ __('staff.activity.person') }}</label>
            <select id="user" name="user" class="rounded-lg border border-primary-gray px-3 py-2 text-sm">
                <option value="">{{ __('staff.activity.everyone') }}</option>
                @foreach ($people as $person)
                    <option value="{{ $person->id }}" @selected((string) request('user') === (string) $person->id)>{{ $person->name }} ({{ __('staff.roles.' . $person->role) }})</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="type" class="block text-sm font-medium text-primary-dark mb-1">{{ __('staff.activity.what') }}</label>
            <select id="type" name="type" class="rounded-lg border border-primary-gray px-3 py-2 text-sm">
                <option value="">{{ __('staff.activity.everything') }}</option>
                @foreach ($types as $option)
                    <option value="{{ $option }}" @selected(request('type') === $option)>{{ $type($option) }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="rounded-lg bg-primary-dark px-4 py-2 text-sm font-semibold text-white hover:bg-primary-dark/90">{{ __('staff.activity.filter') }}</button>
    </form>

    <div class="bg-white rounded-xl shadow divide-y divide-primary-gray/40">
        @forelse ($activities as $activity)
            <article class="p-4 sm:p-5 space-y-2">
                <div class="flex flex-wrap items-baseline justify-between gap-2">
                    <p class="text-sm text-primary-dark">
                        <span class="font-semibold"><bdi>{{ $activity->user_name }}</bdi></span>
                        <span aria-hidden="true">·</span>
                        {{ __('staff.activity.actions.' . $activity->action, ['what' => $type($activity->subject_type) . ($activity->subject_label ? ' ' . __('staff.activity.quote', ['label' => $activity->subject_label]) : '')]) }}
                    </p>
                    <time datetime="{{ $activity->created_at->toIso8601String() }}" class="text-xs text-primary-dark/60" dir="ltr">
                        {{ $activity->created_at->timezone('Europe/Amsterdam')->format('d-m-Y H:i') }}
                    </time>
                </div>
                @if (!empty($activity->changes))
                    <ul class="text-xs text-primary-dark/80 space-y-1">
                        @foreach ($activity->changes as $key => $change)
                            <li>
                                <span class="font-medium">{{ $field($key) }}:</span>
                                @if ($change === null)
                                    {{ __('staff.activity.changed') }}
                                @else
                                    <bdi class="line-through text-primary-dark/50">{{ $show($change[0], $key) }}</bdi>
                                    <span aria-hidden="true" class="rtl:hidden">→</span><span aria-hidden="true" class="hidden rtl:inline">←</span><span class="sr-only">{{ __('staff.activity.to') }}</span>
                                    <bdi>{{ $show($change[1], $key) }}</bdi>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </article>
        @empty
            <p class="p-6 text-sm text-primary-dark/60">{{ __('staff.activity.empty') }}</p>
        @endforelse
    </div>

    {{ $activities->links() }}
    <p class="text-xs text-primary-dark/50">{{ __('staff.activity.kept') }}</p>
</div>
@endsection
