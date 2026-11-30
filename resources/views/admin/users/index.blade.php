@extends('layouts.admin', ['title' => __('admin.users.index.title')])

@section('content')
@php
    $userDeleteActionTemplate = route('admin.users.destroy', ['locale' => app()->getLocale(), 'user' => '__USER__']);

    $roleCounts = \App\Models\User::query()->selectRaw('role, count(*) as total')->groupBy('role')->pluck('total', 'role');
    $totalUsers = (int) $roleCounts->sum();
    $adminUsers = (int) (($roleCounts['admin'] ?? 0) + ($roleCounts['staff'] ?? 0));
    $normalUsers = (int) ($roleCounts['customer'] ?? 0);

    // Orders per user on this page, in one query.
    $orderCounts = \App\Models\Order::query()
        ->whereIn('user_id', $users->pluck('id'))
        ->selectRaw('user_id, count(*) as total')->groupBy('user_id')
        ->pluck('total', 'user_id');

    $currentRole = request('role');
    $search = request('q');
    $rolePills = ['admin' => 'pill-gold', 'staff' => 'pill-accent', 'customer' => 'pill-neutral'];
    $permissionTotal = count(\App\Models\User::PERMISSIONS);
@endphp

<div x-data="{ deleteModalOpen: false, deleteUserId: null, deleteUserName: '' }" @keydown.escape="deleteModalOpen = false" class="admin-page">

    {{-- Header --}}
    <div class="admin-header">
        <div>
            <h1 class="admin-title">{{ __('admin.users.index.title') }}</h1>
            <p class="admin-subtitle">{{ __('admin_people.users.subtitle') }}</p>
        </div>
        <a href="{{ r('admin.users.create') }}" class="btn-accent btn-sm">
            @include('admin.partials.icon', ['name' => 'plus', 'class' => 'h-4 w-4'])
            {{ __('admin.users.actions.create_user') }}
        </a>
    </div>

    {{-- Stats --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3" data-reveal="up" data-reveal-stagger="60">
        @foreach ([
            ['label' => __('admin.users.stats.total'), 'value' => $totalUsers, 'hint' => __('admin.users.stats.active_accounts'), 'icon' => 'users'],
            ['label' => __('admin.users.stats.admin'), 'value' => $adminUsers, 'hint' => __('admin.users.stats.admin_accounts'), 'icon' => 'shield-check'],
            ['label' => __('admin.users.stats.regular'), 'value' => $normalUsers, 'hint' => __('admin.users.stats.customer_accounts'), 'icon' => 'shopping-bag'],
        ] as $stat)
            <div class="stat-card">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="stat-label">{{ $stat['label'] }}</p>
                        <p class="stat-value">{{ number_format($stat['value']) }}</p>
                        <p class="mt-1 text-xs text-primary-800/50">{{ $stat['hint'] }}</p>
                    </div>
                    <span class="stat-icon">@include('admin.partials.icon', ['name' => $stat['icon'], 'class' => 'h-5 w-5'])</span>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Filters --}}
    <div class="admin-toolbar md:justify-between">
        <nav class="segmented max-w-full overflow-x-auto" aria-label="{{ __('admin.users.index.filters.role') }}">
            @foreach (['' => __('admin_people.users.all'), 'admin' => __('staff.roles.admin'), 'staff' => __('staff.roles.staff'), 'customer' => __('staff.roles.customer')] as $value => $label)
                @php $count = $value === '' ? $totalUsers : (int) ($roleCounts[$value] ?? 0); @endphp
                <a href="{{ r('admin.users.index', array_filter(['role' => $value, 'q' => $search], fn ($v) => filled($v))) }}"
                   class="inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap"
                   @if ((string) $currentRole === $value) aria-current="page" @endif>
                    {{ $label }}
                    <span class="rounded-md bg-primary-800/5 px-1.5 text-[11px] tabular-nums text-primary-800/60">{{ $count }}</span>
                </a>
            @endforeach
        </nav>

        <form method="GET" class="flex w-full gap-2 md:w-auto" role="search">
            @if ($currentRole)<input type="hidden" name="role" value="{{ $currentRole }}">@endif
            <label for="q" class="sr-only">{{ __('admin.users.index.filters.search') }}</label>
            <div class="relative flex-1 md:w-72">
                <span class="pointer-events-none absolute inset-y-0 start-3 flex items-center text-primary-800/40">
                    @include('admin.partials.icon', ['name' => 'search', 'class' => 'h-4 w-4'])
                </span>
                <input type="search" id="q" name="q" value="{{ $search }}" placeholder="{{ __('admin_people.users.search_placeholder') }}" class="admin-input ps-9">
            </div>
            <button type="submit" class="btn-primary btn-sm h-[42px] rounded-xl px-4">{{ __('admin.users.actions.search') }}</button>
            @if (filled($search) || filled($currentRole))
                <a href="{{ r('admin.users.index') }}" class="btn-ghost btn-sm h-[42px] rounded-xl px-3">{{ __('admin.users.actions.reset') }}</a>
            @endif
        </form>
    </div>

    {{-- Table --}}
    <div class="admin-card overflow-hidden">
        <div class="admin-card-header">
            <h2 class="admin-card-title">{{ trans_choice('admin_people.users.results', $users->total(), ['count' => number_format($users->total())]) }}</h2>
        </div>

        @if ($users->count() > 0)
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>{{ __('admin_people.users.col_user') }}</th>
                            <th>{{ __('admin.users.table.role') }}</th>
                            <th>{{ __('admin_people.users.col_access') }}</th>
                            <th class="text-end">{{ __('admin_people.users.col_orders') }}</th>
                            <th>{{ __('admin_people.users.col_joined') }}</th>
                            <th class="relative text-end"><span class="sr-only">{{ __('admin.users.table.actions') }}</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($users as $user)
                            @php
                                $isSelf = $user->is(auth()->user());
                                $permissions = collect($user->permissions ?? []);
                                $avatar = $user->avatarUrl();
                            @endphp
                            <tr>
                                <td>
                                    <a href="{{ route('admin.users.show', ['locale' => app()->getLocale(), 'user' => $user]) }}" class="group flex min-w-[14rem] items-center gap-3">
                                        @if ($avatar)
                                            <img src="{{ $avatar }}" alt="" class="h-9 w-9 shrink-0 rounded-full object-cover">
                                        @else
                                            <span @class([
                                                'flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-sm font-semibold',
                                                'bg-oud-300/25 text-oud-600' => $user->role === 'admin',
                                                'bg-accent-50 text-accent-600' => $user->role === 'staff',
                                                'bg-sand-100 text-primary-800/70' => ! in_array($user->role, ['admin', 'staff'], true),
                                            ])>{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                                        @endif
                                        <span class="min-w-0">
                                            <span class="flex items-center gap-2 font-medium text-primary-800 group-hover:text-accent-600">
                                                <bdi class="truncate">{{ $user->name }}</bdi>
                                                @if ($isSelf)<span class="pill pill-info">{{ __('admin_people.users.you') }}</span>@endif
                                            </span>
                                            <span class="block truncate text-xs text-primary-800/55" dir="ltr">{{ $user->email }}</span>
                                        </span>
                                    </a>
                                </td>
                                <td>
                                    <span class="pill {{ $rolePills[$user->role] ?? 'pill-neutral' }}">{{ __('staff.roles.' . $user->role) }}</span>
                                </td>
                                <td>
                                    @if ($user->role === 'admin')
                                        <span class="text-xs font-medium text-oud-600">{{ __('admin_people.users.full_access') }}</span>
                                    @elseif ($user->role === 'staff')
                                        @if ($permissions->isEmpty())
                                            <span class="text-xs text-primary-800/45">{{ __('admin_people.users.no_sections') }}</span>
                                        @else
                                            <div class="flex max-w-xs flex-wrap gap-1" title="{{ $permissions->map(fn ($p) => __('staff.permissions.' . $p))->join(', ') }}">
                                                @foreach ($permissions->take(3) as $permission)
                                                    <span class="rounded-md bg-sand-100 px-1.5 py-0.5 text-[11px] font-medium text-primary-800/70">{{ __('staff.permissions.' . $permission) }}</span>
                                                @endforeach
                                                @if ($permissions->count() > 3)
                                                    <span class="rounded-md bg-accent-50 px-1.5 py-0.5 text-[11px] font-medium text-accent-600">{{ __('admin_people.users.more', ['count' => $permissions->count() - 3]) }}</span>
                                                @endif
                                            </div>
                                        @endif
                                    @else
                                        <span class="text-xs text-primary-800/45">{{ __('admin_people.users.no_admin_access') }}</span>
                                    @endif
                                </td>
                                <td class="text-end tabular-nums">{{ (int) ($orderCounts[$user->id] ?? 0) ?: '—' }}</td>
                                <td class="whitespace-nowrap text-primary-800/65">{{ $user->created_at?->translatedFormat('j M Y') }}</td>
                                <td>
                                    <div class="flex items-center justify-end gap-1">
                                        <a href="{{ route('admin.users.edit', ['locale' => app()->getLocale(), 'user' => $user]) }}" class="icon-btn"
                                           title="{{ __('admin.users.actions.edit') }}" aria-label="{{ __('admin.users.actions.edit') }}: {{ $user->name }}">
                                            @include('admin.partials.icon', ['name' => 'pencil', 'class' => 'h-4 w-4'])
                                        </a>
                                        @unless ($isSelf)
                                            <button type="button" class="icon-btn-danger"
                                                    title="{{ __('admin.users.actions.delete') }}" aria-label="{{ __('admin.users.actions.delete') }}: {{ $user->name }}"
                                                    @click="deleteModalOpen = true; deleteUserId = '{{ $user->id }}'; deleteUserName = @js($user->name);">
                                                @include('admin.partials.icon', ['name' => 'trash', 'class' => 'h-4 w-4'])
                                            </button>
                                        @endunless
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($users->hasPages())
                <div class="border-t border-primary-800/[0.06] px-5 py-4">
                    {{ $users->links() }}
                </div>
            @endif
        @else
            <div class="empty-state">
                <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-sand-100 text-primary-800/50">
                    @include('admin.partials.icon', ['name' => 'users', 'class' => 'h-7 w-7'])
                </span>
                <p class="text-base font-semibold text-primary-800">{{ __('admin.users.empty.title') }}</p>
                <p class="max-w-sm text-sm">{{ __('admin_people.users.empty_hint') }}</p>
                <div class="mt-2 flex flex-wrap justify-center gap-2">
                    @if (filled($search) || filled($currentRole))
                        <a href="{{ r('admin.users.index') }}" class="btn-ghost btn-sm">{{ __('admin.users.actions.reset') }}</a>
                    @endif
                    <a href="{{ r('admin.users.create') }}" class="btn-accent btn-sm">{{ __('admin.users.actions.create_user') }}</a>
                </div>
            </div>
        @endif
    </div>

    {{-- Delete confirmation --}}
    <div x-show="deleteModalOpen" @click.self="deleteModalOpen = false" x-transition.opacity
         class="fixed inset-0 z-50 flex items-center justify-center bg-primary-900/50 p-4 backdrop-blur-sm" style="display: none;"
         role="dialog" aria-modal="true" aria-labelledby="delete-user-title">
        <div @click.stop x-show="deleteModalOpen"
             x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95"
             class="w-full max-w-md space-y-5 rounded-2xl bg-white p-6 shadow-lift">
            <div class="flex items-start gap-4">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-red-50 text-red-600">
                    @include('admin.partials.icon', ['name' => 'trash', 'class' => 'h-5 w-5'])
                </span>
                <div>
                    <h3 id="delete-user-title" class="text-lg font-semibold text-primary-800">{{ __('admin.users.delete_modal.title') }}</h3>
                    <p class="mt-1 text-sm text-primary-800/65">
                        {{ __('admin.users.delete_modal.message') }} <span class="font-semibold text-primary-800" x-text="deleteUserName"></span>? {{ __('admin.users.delete_modal.cannot_undo') }}
                    </p>
                </div>
            </div>

            <form :action="'{{ $userDeleteActionTemplate }}'.replace('__USER__', deleteUserId)" method="POST" style="display: none;"
                  @keydown.enter.window="if (deleteModalOpen) this.submit()" id="deleteUserForm">
                @csrf
                @method('DELETE')
            </form>
            <div class="flex items-center justify-end gap-2">
                <button type="button" @click="deleteModalOpen = false" class="btn-ghost btn-sm">{{ __('admin.users.actions.cancel') }}</button>
                <button type="button" @click="document.getElementById('deleteUserForm').submit(); deleteModalOpen = false;" class="btn-danger btn-sm">
                    {{ __('admin.users.actions.delete') }}
                </button>
            </div>
        </div>
    </div>
</div>
@endsection
