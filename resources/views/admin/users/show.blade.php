@extends('layouts.admin', ['title' => __('admin.users.show.title')])

@section('content')
@php
    $orders = $user->orders->sortByDesc('created_at')->values();
    $orderCount = $orders->count();
    $spent = (float) $orders->sum('total');
    $lastOrder = $orders->first();
    $avatar = $user->avatarUrl();
    $rolePill = ['admin' => 'pill-gold', 'staff' => 'pill-accent', 'customer' => 'pill-neutral'][$user->role] ?? 'pill-neutral';
    $statusPill = [
        'pending' => 'pill-warning', 'paid' => 'pill-info', 'processing' => 'pill-info', 'shipped' => 'pill-accent',
        'delivered' => 'pill-success', 'cancelled' => 'pill-danger', 'refunded' => 'pill-neutral',
    ];
    $address = collect([$user->address_line1 ?: $user->address, $user->address_line2, trim(($user->postal_code ?? '') . ' ' . ($user->city ?? '')), $user->country])->filter()->implode(', ');
@endphp
<div class="admin-page max-w-6xl">
    <div class="admin-header">
        <a href="{{ r('admin.users.index') }}" class="inline-flex items-center gap-1.5 text-sm text-primary-800/60 transition hover:text-primary-800">
            @include('admin.partials.icon', ['name' => 'arrow-left', 'class' => 'h-4 w-4 rtl:rotate-180'])
            {{ __('admin.users.index.title') }}
        </a>
    </div>

    {{-- Profile header --}}
    <section class="admin-card overflow-hidden">
        <div class="h-20 bg-gradient-to-br from-primary-800 to-primary-900"></div>
        <div class="flex flex-col gap-4 px-5 pb-5 sm:flex-row sm:items-end sm:justify-between">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-end">
                @if ($avatar)
                    <img src="{{ $avatar }}" alt="" class="-mt-10 h-20 w-20 shrink-0 rounded-2xl border-4 border-white object-cover shadow-soft">
                @else
                    <span class="-mt-10 flex h-20 w-20 shrink-0 items-center justify-center rounded-2xl border-4 border-white bg-accent-400 font-heading text-3xl text-white shadow-soft">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                @endif
                <div class="min-w-0">
                    <h1 class="admin-title truncate"><bdi>{{ $user->name }}</bdi></h1>
                    <div class="mt-1 flex flex-wrap items-center gap-2 text-sm text-primary-800/60">
                        <span dir="ltr">{{ $user->email }}</span>
                        <span class="pill {{ $rolePill }}">{{ __('staff.roles.' . $user->role) }}</span>
                        <span class="pill {{ $user->email_verified_at ? 'pill-success' : 'pill-neutral' }}">{{ $user->email_verified_at ? __('admin.users.show.fields.verified') : __('admin.users.show.fields.not_verified') }}</span>
                    </div>
                </div>
            </div>
            <a href="{{ route('admin.users.edit', ['locale' => app()->getLocale(), 'user' => $user]) }}" class="btn-primary btn-sm self-start sm:self-auto">
                @include('admin.partials.icon', ['name' => 'pencil', 'class' => 'h-4 w-4'])
                {{ __('admin.users.actions.edit') }}
            </a>
        </div>
    </section>

    {{-- Stats --}}
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4" data-reveal="up" data-reveal-stagger="60">
        <div class="stat-card">
            <p class="stat-label">{{ __('admin.users.show.fields.total_orders') }}</p>
            <p class="stat-value">{{ $orderCount }}</p>
        </div>
        <div class="stat-card">
            <p class="stat-label">{{ __('admin.users.show.fields.total_spent') }}</p>
            <p class="stat-value">{{ money($spent) }}</p>
        </div>
        <div class="stat-card">
            <p class="stat-label">{{ __('admin_people.users.average_order') }}</p>
            <p class="stat-value">{{ $orderCount ? money($spent / $orderCount) : '—' }}</p>
        </div>
        <div class="stat-card">
            <p class="stat-label">{{ __('admin.users.table.created_at') }}</p>
            <p class="stat-value text-xl md:text-2xl">{{ $user->created_at?->translatedFormat('j M Y') }}</p>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        {{-- Recent orders --}}
        <section class="admin-card overflow-hidden lg:col-span-2">
            <div class="admin-card-header">
                <h2 class="admin-card-title">{{ __('admin_people.users.recent_orders') }}</h2>
            </div>
            @if ($orderCount)
                <div class="admin-table-wrap">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>{{ __('admin_people.users.order') }}</th>
                                <th>{{ __('admin_people.users.date') }}</th>
                                <th>{{ __('admin_people.users.status') }}</th>
                                <th class="text-end">{{ __('admin_people.users.total') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($orders->take(8) as $order)
                                <tr>
                                    <td class="font-medium">
                                        @if (auth()->user()?->canManage('orders'))
                                            <a href="{{ r('admin.orders.show', $order) }}" class="hover:text-accent-600" dir="ltr">{{ $order->number ?? '#' . $order->id }}</a>
                                        @else
                                            <span dir="ltr">{{ $order->number ?? '#' . $order->id }}</span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap text-primary-800/65">{{ $order->created_at?->translatedFormat('j M Y') }}</td>
                                    <td><span class="pill {{ $statusPill[$order->status] ?? 'pill-neutral' }}">{{ __('orders.status.' . $order->status) }}</span></td>
                                    <td class="text-end tabular-nums">{{ money($order->total) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="empty-state py-12">
                    <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-sand-100 text-primary-800/50">
                        @include('admin.partials.icon', ['name' => 'shopping-bag', 'class' => 'h-6 w-6'])
                    </span>
                    <p class="text-sm">{{ __('admin_people.users.no_orders') }}</p>
                </div>
            @endif
        </section>

        {{-- Details --}}
        <section class="admin-card lg:self-start">
            <div class="admin-card-header">
                <h2 class="admin-card-title">{{ __('admin_people.users.contact') }}</h2>
            </div>
            <dl class="admin-card-body space-y-4 text-sm">
                <div>
                    <dt class="text-xs text-primary-800/50">{{ __('admin_people.users.phone') }}</dt>
                    <dd class="mt-0.5 text-primary-800" dir="ltr">{{ $user->phone ?: __('admin_people.users.not_set') }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-primary-800/50">{{ __('admin_people.users.address') }}</dt>
                    <dd class="mt-0.5 text-primary-800">{{ $address ?: __('admin_people.users.not_set') }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-primary-800/50">{{ __('admin_people.users.newsletter') }}</dt>
                    <dd class="mt-0.5 text-primary-800">{{ $user->newsletter_opt_in ? __('admin_people.users.subscribed') : __('admin_people.users.not_subscribed') }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-primary-800/50">{{ __('admin.users.show.fields.last_login') }}</dt>
                    <dd class="mt-0.5 text-primary-800">{{ $user->last_login_at?->diffForHumans() ?? __('admin.users.show.fields.never') }}</dd>
                </div>
                @if ($lastOrder)
                    <div>
                        <dt class="text-xs text-primary-800/50">{{ __('admin_people.users.last_order') }}</dt>
                        <dd class="mt-0.5 text-primary-800">{{ $lastOrder->created_at?->diffForHumans() }}</dd>
                    </div>
                @endif
                @if ($user->canAccessAdmin())
                    <div class="flex items-center gap-2 border-t border-primary-800/[0.06] pt-4 text-xs text-primary-800/65">
                        @include('admin.partials.icon', ['name' => 'shield-check', 'class' => 'h-4 w-4 ' . ($user->usesTwoFactor() ? 'text-emerald-600' : 'text-primary-800/40')])
                        {{ $user->usesTwoFactor() ? __('admin_people.users.two_factor_on') : __('admin_people.users.two_factor_off') }}
                    </div>
                @endif
            </dl>
        </section>
    </div>
</div>
@endsection
