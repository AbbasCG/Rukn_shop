@extends('layouts.admin', ['title' => __('admin.users.edit.title')])

@section('content')
@php
    $isSelf = $user->is(auth()->user());
    $rolePill = ['admin' => 'pill-gold', 'staff' => 'pill-accent', 'customer' => 'pill-neutral'][$user->role] ?? 'pill-neutral';
    $avatar = $user->avatarUrl();
@endphp
<div class="admin-page max-w-6xl" x-data="{ resetPassword: {{ old('password') ? 'true' : 'false' }}, showPassword: false, showConfirmPassword: false }">
    <div class="admin-header">
        <div>
            <a href="{{ route('admin.users.index', ['locale' => app()->getLocale()]) }}" class="inline-flex items-center gap-1.5 text-sm text-primary-800/60 transition hover:text-primary-800">
                @include('admin.partials.icon', ['name' => 'arrow-left', 'class' => 'h-4 w-4 rtl:rotate-180'])
                {{ __('admin.users.index.title') }}
            </a>
            <h1 class="admin-title mt-2">{{ __('admin.users.edit.title') }}</h1>
            <p class="admin-subtitle">{{ __('admin.users.edit.subtitle') }}</p>
        </div>
    </div>

    <form action="{{ route('admin.users.update', ['locale' => app()->getLocale(), 'user' => $user]) }}" method="POST" class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        @csrf
        @method('PUT')

        <div class="space-y-6 lg:col-span-2">
            {{-- Account --}}
            <section class="admin-card">
                <div class="admin-card-header">
                    <div>
                        <h2 class="admin-card-title">{{ __('admin_people.users.account') }}</h2>
                        <p class="admin-help mt-0.5">{{ __('admin.users.edit.sections.overview_subtitle') }}</p>
                    </div>
                </div>
                <div class="admin-card-body grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <div>
                        <label for="name" class="admin-label">{{ __('admin.users.form.full_name') }}</label>
                        <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required autofocus
                               placeholder="{{ __('admin.users.form.placeholders.full_name') }}" class="admin-input">
                        @error('name')<p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="email" class="admin-label">{{ __('admin.users.form.email') }}</label>
                        <input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" required dir="ltr"
                               placeholder="{{ __('admin.users.form.placeholders.email') }}" class="admin-input text-start">
                        @error('email')<p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>
                </div>
            </section>

            {{-- Role & permissions --}}
            <section class="admin-card">
                <div class="admin-card-header">
                    <div>
                        <h2 class="admin-card-title">{{ __('admin_people.users.role_title') }}</h2>
                        <p class="admin-help mt-0.5">{{ __('admin_people.users.role_help') }}</p>
                    </div>
                </div>
                <div class="admin-card-body">
                    @include('admin.users.partials.role', ['user' => $user])
                </div>
            </section>

            {{-- Security --}}
            <section class="admin-card">
                <div class="admin-card-header">
                    <div>
                        <h2 class="admin-card-title">{{ __('admin.users.security.title') }}</h2>
                        <p class="admin-help mt-0.5">{{ __('admin.users.security.subtitle') }}</p>
                    </div>
                    <label for="reset-password" class="inline-flex cursor-pointer select-none items-center gap-3">
                        <span class="text-sm font-medium text-primary-800">{{ __('admin.users.security.reset_password') }}</span>
                        <button id="reset-password" type="button" role="switch" :aria-checked="resetPassword"
                                @click="resetPassword = !resetPassword; if (!resetPassword) { showPassword = false; showConfirmPassword = false; }"
                                class="relative inline-flex h-6 w-11 items-center rounded-full transition-colors duration-300 focus:outline-none focus-visible:ring-4 focus-visible:ring-accent-400/20"
                                :class="resetPassword ? 'bg-accent-400' : 'bg-primary-800/15'">
                            <span class="inline-block h-5 w-5 transform rounded-full bg-white shadow transition-transform duration-300"
                                  :class="resetPassword ? 'translate-x-[1.375rem] rtl:-translate-x-[1.375rem]' : 'translate-x-0.5 rtl:-translate-x-0.5'"></span>
                        </button>
                    </label>
                </div>
                <div class="admin-card-body space-y-5">
                    <p class="text-xs text-primary-800/60">{{ __('admin.users.security.helper') }}</p>

                    <div x-show="resetPassword" x-transition.opacity class="grid grid-cols-1 gap-5 sm:grid-cols-2" @if(! old('password')) style="display: none" @endif>
                        <div>
                            <label for="password" class="admin-label">{{ __('admin.users.security.new_password') }}</label>
                            <div class="relative">
                                <input id="password" :type="showPassword ? 'text' : 'password'" type="password" name="password" :disabled="!resetPassword" autocomplete="new-password"
                                       placeholder="{{ __('admin.users.form.placeholders.password') }}" class="admin-input pe-11 disabled:bg-sand-50 disabled:cursor-not-allowed">
                                <button type="button" @click="showPassword = !showPassword"
                                        :aria-label="showPassword ? @js(__('admin.users.security.hide_password')) : @js(__('admin.users.security.show_password'))"
                                        class="absolute end-2 top-1/2 flex h-8 w-8 -translate-y-1/2 items-center justify-center rounded-lg text-primary-800/50 hover:bg-primary-800/5 hover:text-primary-800">
                                    @include('admin.partials.icon', ['name' => 'eye', 'class' => 'h-4 w-4'])
                                </button>
                            </div>
                            <p class="admin-help">{{ __('admin.users.security.password_hint') }}</p>
                            @error('password')<p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="password_confirmation" class="admin-label">{{ __('admin.users.security.confirm_new_password') }}</label>
                            <div class="relative">
                                <input id="password_confirmation" :type="showConfirmPassword ? 'text' : 'password'" type="password" name="password_confirmation" :disabled="!resetPassword" autocomplete="new-password"
                                       placeholder="{{ __('admin.users.form.placeholders.password') }}" class="admin-input pe-11 disabled:bg-sand-50 disabled:cursor-not-allowed">
                                <button type="button" @click="showConfirmPassword = !showConfirmPassword"
                                        :aria-label="showConfirmPassword ? @js(__('admin.users.security.hide_password_confirmation')) : @js(__('admin.users.security.show_password_confirmation'))"
                                        class="absolute end-2 top-1/2 flex h-8 w-8 -translate-y-1/2 items-center justify-center rounded-lg text-primary-800/50 hover:bg-primary-800/5 hover:text-primary-800">
                                    @include('admin.partials.icon', ['name' => 'eye', 'class' => 'h-4 w-4'])
                                </button>
                            </div>
                        </div>
                    </div>

                    @if ($user->canAccessAdmin())
                        <p class="flex items-center gap-2 text-xs text-primary-800/60">
                            @include('admin.partials.icon', ['name' => 'shield-check', 'class' => 'h-4 w-4 ' . ($user->usesTwoFactor() ? 'text-emerald-600' : 'text-primary-800/40')])
                            {{ $user->usesTwoFactor() ? __('admin_people.users.two_factor_on') : __('admin_people.users.two_factor_off') }}
                        </p>
                    @endif
                </div>
            </section>
        </div>

        {{-- Profile summary + actions --}}
        <aside class="space-y-4 lg:sticky lg:top-24 lg:self-start">
            <div class="admin-card overflow-hidden">
                <div class="h-16 bg-gradient-to-br from-primary-800 to-primary-900"></div>
                <div class="-mt-8 px-5 pb-5">
                    @if ($avatar)
                        <img src="{{ $avatar }}" alt="" class="h-16 w-16 rounded-2xl border-4 border-white object-cover shadow-soft">
                    @else
                        <span class="flex h-16 w-16 items-center justify-center rounded-2xl border-4 border-white bg-accent-400 font-heading text-2xl text-white shadow-soft">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                    @endif
                    <p class="mt-3 flex items-center gap-2 font-semibold text-primary-800">
                        <bdi class="truncate">{{ $user->name }}</bdi>
                        @if ($isSelf)<span class="pill pill-info">{{ __('admin_people.users.you') }}</span>@endif
                    </p>
                    <p class="truncate text-sm text-primary-800/55" dir="ltr">{{ $user->email }}</p>
                    <div class="mt-3 flex flex-wrap items-center gap-2">
                        <span class="pill {{ $rolePill }}">{{ __('staff.roles.' . $user->role) }}</span>
                        <span class="text-xs text-primary-800/50">{{ __('admin_people.users.member_since', ['date' => $user->created_at?->translatedFormat('j M Y')]) }}</span>
                    </div>
                </div>
            </div>

            <div class="admin-card admin-card-body space-y-3">
                <button type="submit" class="btn-accent w-full">
                    @include('admin.partials.icon', ['name' => 'check', 'class' => 'h-4 w-4'])
                    {{ __('admin.users.actions.update_user') }}
                </button>
                <a href="{{ route('admin.users.index', ['locale' => app()->getLocale()]) }}" class="btn-ghost w-full">{{ __('admin.users.actions.cancel') }}</a>
            </div>
        </aside>
    </form>

    {{-- Danger zone --}}
    <section class="rounded-2xl border border-red-200 bg-red-50/40 p-5 lg:w-[calc(66.6667%-0.5rem)]">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="flex items-center gap-2 text-base font-semibold text-red-700">
                    @include('admin.partials.icon', ['name' => 'exclamation-triangle', 'class' => 'h-5 w-5'])
                    {{ __('admin_people.users.danger_title') }}
                </h2>
                <p class="mt-1 text-sm text-primary-800/65">{{ $isSelf ? __('admin_people.users.danger_self') : __('admin_people.users.danger_text') }}</p>
            </div>
            @unless ($isSelf)
                <form method="POST" action="{{ route('admin.users.destroy', ['locale' => app()->getLocale(), 'user' => $user]) }}"
                      onsubmit="return confirm(@js(__('admin_people.users.delete_confirm', ['name' => $user->name])))">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn-danger btn-sm">
                        @include('admin.partials.icon', ['name' => 'trash', 'class' => 'h-4 w-4'])
                        {{ __('admin.users.actions.delete') }}
                    </button>
                </form>
            @endunless
        </div>
    </section>
</div>
@endsection
