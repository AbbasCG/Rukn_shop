@props(['title' => 'Admin Panel'])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}" x-data="{ sidebarOpen: false }" :class="sidebarOpen && 'overflow-hidden lg:overflow-auto'">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title }} | Rukn Admin</title>
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#151314">
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/favicon.svg') }}">
    <script>document.documentElement.classList.add('js')</script>
    @include('layouts.partials.fonts')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('layouts.partials.arabic-fonts')
</head>

<body class="admin-body min-h-screen bg-sand-50 font-sans text-primary-800 antialiased">
    @include('layouts.partials.toasts')

    @php
        $adminUser = auth()->user();
        $adminInitial = mb_strtoupper(mb_substr($adminUser->name ?? 'U', 0, 1));
        $locale = app()->getLocale();
        $languages = ['nl' => 'Nederlands', 'ar' => 'العربية', 'en' => 'English'];
    @endphp

    <div class="flex min-h-screen">
        @include('admin.partials.sidebar')

        {{-- Backdrop for the mobile sidebar --}}
        <div x-cloak x-show="sidebarOpen" x-transition.opacity @click="sidebarOpen = false" class="fixed inset-0 z-30 bg-primary-900/40 backdrop-blur-sm lg:hidden"></div>

        <div class="flex min-w-0 flex-1 flex-col">
            {{-- Top bar --}}
            <header class="sticky top-0 z-20 border-b border-primary-800/[0.06] bg-sand-50/85 backdrop-blur-xl">
                <div class="flex h-16 items-center justify-between gap-3 px-4 sm:px-6 lg:px-8">
                    <div class="flex min-w-0 items-center gap-3">
                        <button type="button" class="icon-btn lg:hidden" @click="sidebarOpen = true" aria-label="{{ __('admin_shell.open_menu') }}">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/></svg>
                        </button>
                        <div class="min-w-0">
                            <p class="hidden text-xs text-primary-800/50 sm:block">{{ __('admin_shell.console') }}</p>
                            <h1 class="truncate text-base font-semibold text-primary-800 sm:text-lg">{{ $title }}</h1>
                        </div>
                    </div>

                    <div class="flex items-center gap-1.5 sm:gap-2" x-data="{ openAdminProfile: false, openAdminLanguage: false }">
                        <a href="{{ r('home') }}" target="_blank" rel="noopener" class="btn-ghost btn-sm hidden md:inline-flex">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 0 0 3 8.25v10.5A2.25 2.25 0 0 0 5.25 21h10.5A2.25 2.25 0 0 0 18 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25"/></svg>
                            {{ __('admin_shell.view_shop') }}
                        </a>

                        {{-- Language --}}
                        <div class="relative">
                            <button type="button" @click="openAdminLanguage = !openAdminLanguage" @keydown.escape.window="openAdminLanguage = false"
                                    class="flex h-10 items-center gap-1.5 rounded-xl px-3 text-sm font-medium text-primary-800 transition hover:bg-primary-800/5"
                                    title="{{ __('admin_shell.language') }}" :aria-expanded="openAdminLanguage">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21a9 9 0 1 0 0-18m0 18a9 9 0 1 1 0-18m0 18c2.5 0 4-4 4-9s-1.5-9-4-9m0 18c-2.5 0-4-4-4-9s1.5-9 4-9M3.5 9h17m-17 6h17"/></svg>
                                <span class="uppercase">{{ $locale }}</span>
                            </button>
                            <div x-cloak x-show="openAdminLanguage" @click.outside="openAdminLanguage = false" x-transition
                                 class="absolute end-0 z-50 mt-2 w-44 rounded-2xl border border-primary-800/5 bg-white p-1.5 shadow-lift">
                                @foreach ($languages as $code => $name)
                                    <a href="{{ localizePath($code) }}" class="flex items-center justify-between rounded-xl px-3 py-2 text-sm transition {{ $locale === $code ? 'bg-sand-100 font-semibold' : 'text-primary-800/80 hover:bg-sand-50' }}">
                                        {{ $name }}
                                        @if ($locale === $code)<span class="h-1.5 w-1.5 rounded-full bg-accent-400"></span>@endif
                                    </a>
                                @endforeach
                            </div>
                        </div>

                        {{-- Account --}}
                        <div class="relative">
                            <button type="button" @click="openAdminProfile = !openAdminProfile" @keydown.escape.window="openAdminProfile = false"
                                    class="flex items-center gap-2 rounded-xl p-1 transition hover:bg-primary-800/5 sm:pe-3" :aria-expanded="openAdminProfile">
                                <span class="flex h-8 w-8 items-center justify-center overflow-hidden rounded-full bg-primary-800 text-xs font-semibold text-white">
                                    @if ($adminUser->avatar ?? false)
                                        <img src="{{ $adminUser->avatarUrl() }}" alt="{{ $adminUser->name }}" class="h-full w-full object-cover">
                                    @else
                                        {{ $adminInitial }}
                                    @endif
                                </span>
                                <span class="hidden flex-col text-start leading-tight sm:flex">
                                    <span class="text-sm font-semibold text-primary-800">{{ \Illuminate\Support\Str::of($adminUser->name)->before(' ') }}</span>
                                    <span class="text-[11px] text-primary-800/50">{{ __('staff.roles.' . $adminUser->role) }}</span>
                                </span>
                            </button>

                            <div x-cloak x-show="openAdminProfile" @click.outside="openAdminProfile = false" x-transition
                                 class="absolute end-0 z-50 mt-2 w-56 rounded-2xl border border-primary-800/5 bg-white p-1.5 shadow-lift">
                                <div class="px-3 py-2">
                                    <p class="truncate text-sm font-semibold">{{ $adminUser->name }}</p>
                                    <p class="truncate text-xs text-primary-800/50">{{ $adminUser->email }}</p>
                                </div>
                                <div class="my-1 h-px bg-primary-800/5"></div>
                                <a href="{{ r('profile.edit') }}" class="block rounded-xl px-3 py-2 text-sm text-primary-800/80 hover:bg-sand-50">{{ __('admin_shell.profile') }}</a>
                                <a href="{{ r('home') }}" class="block rounded-xl px-3 py-2 text-sm text-primary-800/80 hover:bg-sand-50">{{ __('admin.footer.back_to_shop') }}</a>
                                <div class="my-1 h-px bg-primary-800/5"></div>
                                <form method="POST" action="{{ r('logout') }}">
                                    @csrf
                                    <button type="submit" class="block w-full rounded-xl px-3 py-2 text-start text-sm text-red-600 hover:bg-red-50">{{ __('home.nav_logout') }}</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </header>

            <main class="flex-1 px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                @yield('content')
            </main>
        </div>
    </div>

    @include('layouts.partials.issue-reporter')
</body>

</html>
