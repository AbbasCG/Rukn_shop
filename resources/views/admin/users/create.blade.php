@extends('layouts.admin', ['title' => __('admin.users.create.title')])

@section('content')
<div class="admin-page max-w-6xl">
    <div class="admin-header">
        <div>
            <a href="{{ r('admin.users.index') }}" class="inline-flex items-center gap-1.5 text-sm text-primary-800/60 transition hover:text-primary-800">
                @include('admin.partials.icon', ['name' => 'arrow-left', 'class' => 'h-4 w-4 rtl:rotate-180'])
                {{ __('admin.users.index.title') }}
            </a>
            <h1 class="admin-title mt-2">{{ __('admin.users.create.title') }}</h1>
            <p class="admin-subtitle">{{ __('admin.users.create.subtitle') }}</p>
        </div>
    </div>

    <form action="{{ r('admin.users.store') }}" method="POST"
          x-data="{ name: @js(old('name', '')), email: @js(old('email', '')), showPassword: false }"
          class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        @csrf

        <div class="space-y-6 lg:col-span-2">
            {{-- Account --}}
            <section class="admin-card">
                <div class="admin-card-header">
                    <div>
                        <h2 class="admin-card-title">{{ __('admin_people.users.account') }}</h2>
                        <p class="admin-help mt-0.5">{{ __('admin_people.users.account_help') }}</p>
                    </div>
                </div>
                <div class="admin-card-body grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <div>
                        <label for="name" class="admin-label">{{ __('admin.users.form.full_name') }}</label>
                        <input id="name" name="name" type="text" x-model="name" value="{{ old('name') }}" required autofocus autocomplete="off"
                               placeholder="{{ __('admin.users.form.placeholders.full_name') }}" class="admin-input">
                        @error('name')<p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="email" class="admin-label">{{ __('admin.users.form.email') }}</label>
                        <input id="email" type="email" name="email" x-model="email" value="{{ old('email') }}" required dir="ltr" autocomplete="off"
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
                    @include('admin.users.partials.role', ['user' => null])
                </div>
            </section>

            {{-- Password --}}
            <section class="admin-card">
                <div class="admin-card-header">
                    <div>
                        <h2 class="admin-card-title">{{ __('admin_people.users.password') }}</h2>
                        <p class="admin-help mt-0.5">{{ __('admin_people.users.password_help') }}</p>
                    </div>
                    <button type="button" @click="showPassword = ! showPassword" class="btn-ghost btn-sm h-9 px-3"
                            :aria-label="showPassword ? @js(__('admin.users.security.hide_password')) : @js(__('admin.users.security.show_password'))">
                        @include('admin.partials.icon', ['name' => 'eye', 'class' => 'h-4 w-4'])
                        <span x-text="showPassword ? @js(__('admin.users.security.hide_password')) : @js(__('admin.users.security.show_password'))">{{ __('admin.users.security.show_password') }}</span>
                    </button>
                </div>
                <div class="admin-card-body grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <div>
                        <label for="password" class="admin-label">{{ __('admin.users.security.password') }}</label>
                        <input id="password" :type="showPassword ? 'text' : 'password'" type="password" name="password" required autocomplete="new-password"
                               placeholder="{{ __('admin.users.form.placeholders.password') }}" class="admin-input">
                        @error('password')<p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="password_confirmation" class="admin-label">{{ __('admin.users.security.confirm_password') }}</label>
                        <input id="password_confirmation" :type="showPassword ? 'text' : 'password'" type="password" name="password_confirmation" required autocomplete="new-password"
                               placeholder="{{ __('admin.users.form.placeholders.password') }}" class="admin-input">
                    </div>
                </div>
            </section>
        </div>

        {{-- Preview + actions --}}
        <aside class="space-y-4 lg:sticky lg:top-24 lg:self-start">
            <div class="admin-card overflow-hidden">
                <div class="h-16 bg-gradient-to-br from-primary-800 to-primary-900"></div>
                <div class="-mt-8 px-5 pb-5">
                    <span class="flex h-16 w-16 items-center justify-center rounded-2xl border-4 border-white bg-accent-400 font-heading text-2xl text-white shadow-soft"
                          x-text="(name.trim() || '?').charAt(0).toUpperCase()">?</span>
                    <p class="mt-3 truncate font-semibold text-primary-800" x-text="name.trim() || @js(__('admin_people.users.new_user'))">{{ __('admin_people.users.new_user') }}</p>
                    <p class="truncate text-sm text-primary-800/55" dir="ltr" x-text="email || '—'">—</p>
                    <p class="mt-4 text-xs uppercase tracking-wider text-primary-800/40 rtl:tracking-normal">{{ __('admin_people.users.preview') }}</p>
                </div>
            </div>

            <div class="admin-card admin-card-body space-y-3">
                <button type="submit" class="btn-accent w-full">
                    @include('admin.partials.icon', ['name' => 'plus', 'class' => 'h-4 w-4'])
                    {{ __('admin.users.actions.create_user') }}
                </button>
                <a href="{{ r('admin.users.index') }}" class="btn-ghost w-full">{{ __('admin.users.actions.cancel') }}</a>
            </div>

            <p class="flex gap-2 rounded-2xl bg-oud-300/10 p-4 text-xs leading-relaxed text-primary-800/70">
                @include('admin.partials.icon', ['name' => 'shield-check', 'class' => 'h-4 w-4 shrink-0 text-oud-600'])
                {{ __('admin_people.users.two_factor_note') }}
            </p>
        </aside>
    </form>
</div>
@endsection
