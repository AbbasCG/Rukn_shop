@php
    $locale = app()->getLocale();
    $languages = ['nl' => 'Nederlands', 'ar' => 'العربية', 'en' => 'English'];

    $initialCartCount = 0;
    if (Auth::check()) {
        $qtyCol = \Illuminate\Support\Facades\Schema::hasColumn('carts', 'quantity') ? 'quantity' : 'quanttty';
        $initialCartCount = \App\Models\Cart::where('user_id', Auth::id())->sum($qtyCol);
    } else {
        $initialCartCount = session('cart.count', 0);
    }

    $links = [
        ['route' => 'home', 'label' => __('home.nav_home'), 'active' => request()->routeIs('home')],
        ['route' => 'products.index', 'label' => __('home.nav_shop'), 'active' => request()->routeIs('products.*')],
        ['route' => 'mabkharas', 'label' => __('ui.nav.mabkharas'), 'active' => request()->routeIs('mabkharas')],
        ['route' => 'collections', 'label' => __('ui.nav.collections'), 'active' => request()->routeIs('collections')],
        ['route' => 'bakhoor-guide', 'label' => __('ui.nav.bakhoor_guide'), 'active' => request()->routeIs('bakhoor-guide')],
        ['route' => 'about', 'label' => __('home.nav_about'), 'active' => request()->routeIs('about')],
        ['route' => 'contact', 'label' => __('home.nav_contact'), 'active' => request()->routeIs('contact')],
    ];
    if (\Illuminate\Support\Facades\Route::has('deals')) {
        $links[] = ['route' => 'deals', 'label' => __('home.nav_deals'), 'active' => request()->routeIs('deals')];
    }

    $announcements = [
        __('ui.announcement.free_shipping', ['amount' => number_format((float) config('shop.shipping.free_threshold', 50), 0)]),
        __('ui.announcement.returns', ['days' => config('shop.returns.days', 14)]),
        \App\Support\Payments::onlineEnabled() ? __('ui.announcement.secure') : __('ui.announcement.secure_cod'),
        __('ui.announcement.handpicked'),
    ];
@endphp

<span id="cart-initial-count" class="hidden">{{ (int) $initialCartCount }}</span>
<script>
    document.addEventListener('alpine:init', () => {
        Alpine.store('wishlist', { count: {{ \App\Support\Wishlist::count() }} });
    });
</script>
<script>
    document.addEventListener('alpine:init', () => {
        const el = document.getElementById('cart-initial-count');
        const initialCartCount = parseInt(el ? el.textContent : '0', 10);
        if (!Alpine.store('cart')) {
            Alpine.store('cart', {
                count: initialCartCount
            });
        } else {
            Alpine.store('cart').count = initialCartCount;
        }
    });
</script>

{{-- Announcement bar --}}
<div class="relative z-50 bg-primary-800 text-primary-50">
    <div class="marquee py-2.5 text-xs font-medium tracking-wide">
        @for ($loopCopy = 0; $loopCopy < 2; $loopCopy++)
            <div class="marquee-track" @if($loopCopy) aria-hidden="true" @endif>
                @foreach ([...$announcements, ...$announcements] as $message)
                    <span class="flex items-center gap-12 whitespace-nowrap">
                        <span>{{ $message }}</span>
                        <svg class="h-3 w-3 text-oud-400" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 0l3 9 9 3-9 3-3 9-3-9-9-3 9-3z"/></svg>
                    </span>
                @endforeach
            </div>
        @endfor
    </div>
</div>

<header
    x-data="{ open: false, search: false }"
    x-effect="document.documentElement.classList.toggle('overflow-hidden', open)"
    @keydown.escape.window="open = false; search = false"
    data-header-scroll
    class="group/header sticky top-0 z-40 border-b border-transparent bg-sand-50/80 backdrop-blur-xl transition-all duration-500 [&.is-scrolled]:border-primary-800/5 [&.is-scrolled]:bg-sand-50/90 [&.is-scrolled]:shadow-soft">

    <div class="container-x">
        <div class="flex h-16 items-center justify-between gap-4 transition-all duration-500 sm:h-20 group-[.is-scrolled]/header:sm:h-16">
            {{-- Logo --}}
            <a href="{{ r('home') }}" class="shrink-0 transition-opacity hover:opacity-80" aria-label="Rukn">
                <x-application-logo class="block h-9 w-auto transition-all duration-500 sm:h-11 group-[.is-scrolled]/header:sm:h-9" />
            </a>

            {{-- Desktop links --}}
            <nav class="hidden flex-1 items-center justify-center xl:flex" aria-label="{{ __('ui.nav.menu') }}">
                <ul class="flex items-center gap-1 rounded-full border border-primary-800/5 bg-white/60 p-1 shadow-sm backdrop-blur">
                    @foreach ($links as $link)
                        <li>
                            <x-nav-link :href="r($link['route'])" :active="$link['active']">{{ $link['label'] }}</x-nav-link>
                        </li>
                    @endforeach
                    @auth
                        @if (auth()->user()->canAccessAdmin())
                            <li>
                                <x-nav-link :href="r('admin.dashboard')" :active="request()->routeIs('admin.*')">{{ __('home.nav_admin') }}</x-nav-link>
                            </li>
                        @endif
                    @endauth
                </ul>
            </nav>

            {{-- Actions --}}
            <div class="flex items-center gap-1 sm:gap-1.5">
                {{-- Search --}}
                <button type="button" @click="search = true; $nextTick(() => $refs.searchInput.focus())"
                        class="flex h-10 w-10 items-center justify-center rounded-full text-primary-800 transition hover:bg-primary-800/5"
                        aria-label="{{ __('ui.nav.search') }}" title="{{ __('ui.nav.search') }}">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.35-4.35M10.5 18a7.5 7.5 0 1 1 0-15 7.5 7.5 0 0 1 0 15Z"/></svg>
                </button>

                {{-- Language --}}
                <div class="relative hidden sm:block" x-data="{ openLanguage: false }">
                    <button type="button" @click="openLanguage = !openLanguage" @keydown.escape.window="openLanguage = false"
                            class="flex h-10 items-center gap-1.5 rounded-full px-3 text-sm font-medium text-primary-800 transition hover:bg-primary-800/5"
                            title="{{ __('home.nav_language') }}" :aria-expanded="openLanguage">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21a9 9 0 1 0 0-18m0 18a9 9 0 1 1 0-18m0 18c2.5 0 4-4 4-9s-1.5-9-4-9m0 18c-2.5 0-4-4-4-9s1.5-9 4-9M3.5 9h17m-17 6h17"/></svg>
                        <span class="uppercase">{{ $locale }}</span>
                    </button>
                    <div x-cloak x-show="openLanguage" @click.outside="openLanguage = false"
                         x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0"
                         x-transition:leave="transition ease-in duration-150" x-transition:leave-end="opacity-0"
                         class="absolute end-0 mt-3 w-44 overflow-hidden rounded-2xl border border-primary-800/5 bg-white p-1.5 shadow-lift">
                        @foreach ($languages as $code => $name)
                            <a href="{{ localizePath($code) }}" class="flex items-center justify-between rounded-xl px-3 py-2.5 text-sm transition {{ $locale === $code ? 'bg-sand-100 font-semibold text-primary-800' : 'text-primary-800/80 hover:bg-sand-50' }}">
                                <span>{{ $name }}</span>
                                @if ($locale === $code)
                                    <span class="h-1.5 w-1.5 rounded-full bg-accent-400"></span>
                                @endif
                            </a>
                        @endforeach
                    </div>
                </div>

                {{-- Wishlist --}}
                <a href="{{ r('wishlist.index') }}" class="relative flex h-10 w-10 items-center justify-center rounded-full text-primary-800 transition hover:bg-primary-800/5 {{ request()->routeIs('wishlist.*') ? 'bg-primary-800/5' : '' }}" title="{{ __('wishlist.title') }}" aria-label="{{ __('wishlist.title') }}">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12z" /></svg>
                    <span x-cloak x-show="$store.wishlist && $store.wishlist.count > 0" x-text="$store.wishlist ? $store.wishlist.count : ''" class="absolute -end-0.5 -top-0.5 flex h-[18px] min-w-[18px] items-center justify-center rounded-full bg-accent-400 px-1 text-[10px] font-bold text-white ring-2 ring-sand-50"></span>
                </a>

                {{-- Cart --}}
                <a href="{{ r('cart.index') }}" class="relative flex h-10 w-10 items-center justify-center rounded-full text-primary-800 transition hover:bg-primary-800/5 {{ request()->routeIs('cart.*') ? 'bg-primary-800/5' : '' }}" title="{{ __('home.nav_cart') }}" aria-label="{{ __('home.nav_cart') }}">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5V6a3.75 3.75 0 1 0-7.5 0v4.5m11.356-1.993 1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 0 1-1.12-1.243l1.264-12A1.125 1.125 0 0 1 5.513 7.5h12.974c.576 0 1.059.435 1.119 1.007Z"/></svg>
                    <span x-cloak x-show="$store.cart.count > 0" x-text="$store.cart.count" class="absolute -end-0.5 -top-0.5 flex h-[18px] min-w-[18px] items-center justify-center rounded-full bg-accent-400 px-1 text-[10px] font-bold text-white ring-2 ring-sand-50"></span>
                </a>

                {{-- Account --}}
                @auth
                    @php
                        $user = Auth::user();
                        $initial = mb_strtoupper(mb_substr($user->name ?? 'U', 0, 1));
                    @endphp
                    <div class="relative" x-data="{ openProfile: false }">
                        <button type="button" @click="openProfile = !openProfile" @keydown.escape.window="openProfile = false"
                                class="flex items-center gap-2 rounded-full p-1 transition hover:bg-primary-800/5 sm:pe-3" :aria-expanded="openProfile" aria-label="{{ __('ui.nav.account') }}">
                            <span class="flex h-8 w-8 items-center justify-center overflow-hidden rounded-full bg-primary-800 text-xs font-semibold text-white">
                                @if ($user->avatar)
                                    <img src="{{ $user->avatarUrl() }}" alt="{{ $user->name }}" class="h-full w-full object-cover">
                                @else
                                    {{ $initial }}
                                @endif
                            </span>
                            <span class="hidden flex-col text-start leading-tight xl:flex">
                                <span class="text-[11px] text-primary-800/50">{{ __('home.nav_welcome_back') }}</span>
                                <span class="text-sm font-semibold text-primary-800">{{ Str::of($user->name)->before(' ') }}</span>
                            </span>
                        </button>

                        <div x-cloak x-show="openProfile" @click.outside="openProfile = false"
                             x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0"
                             x-transition:leave="transition ease-in duration-150" x-transition:leave-end="opacity-0"
                             class="absolute end-0 mt-3 w-56 overflow-hidden rounded-2xl border border-primary-800/5 bg-white p-1.5 shadow-lift">
                            <div class="px-3 py-2.5">
                                <p class="truncate text-sm font-semibold text-primary-800">{{ $user->name }}</p>
                                <p class="truncate text-xs text-primary-800/50">{{ $user->email }}</p>
                            </div>
                            <div class="my-1 h-px bg-primary-800/5"></div>
                            <a href="{{ r('profile.edit') }}" class="block rounded-xl px-3 py-2.5 text-sm text-primary-800/80 transition hover:bg-sand-50 hover:text-primary-800">{{ __('home.nav_profile') }}</a>
                            @if (Route::has('orders.index') && !$user->isAdmin())
                                <a href="{{ r('orders.index') }}" class="block rounded-xl px-3 py-2.5 text-sm text-primary-800/80 transition hover:bg-sand-50 hover:text-primary-800">{{ __('home.nav_orders') }}</a>
                            @endif
                            @if ($user->canAccessAdmin())
                                <a href="{{ r('admin.dashboard') }}" class="block rounded-xl px-3 py-2.5 text-sm text-primary-800/80 transition hover:bg-sand-50 hover:text-primary-800">{{ __('home.nav_admin') }}</a>
                            @endif
                            <div class="my-1 h-px bg-primary-800/5"></div>
                            <form method="POST" action="{{ r('logout') }}">
                                @csrf
                                <button type="submit" class="block w-full rounded-xl px-3 py-2.5 text-start text-sm text-error-dark transition hover:bg-error/5">{{ __('home.nav_logout') }}</button>
                            </form>
                        </div>
                    </div>
                @else
                    <a href="{{ r('login') }}" class="flex h-10 w-10 items-center justify-center rounded-full text-primary-800 transition hover:bg-primary-800/5" title="{{ __('home.nav_login') }}" aria-label="{{ __('home.nav_login') }}">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z"/></svg>
                    </a>
                @endauth

                {{-- Mobile menu toggle --}}
                <button type="button" @click="open = !open" class="flex h-10 w-10 items-center justify-center rounded-full text-primary-800 transition hover:bg-primary-800/5 xl:hidden"
                        :aria-expanded="open" aria-label="{{ __('ui.nav.menu') }}">
                    <span class="relative block h-3.5 w-5">
                        <span class="absolute inset-x-0 top-0 h-[1.5px] rounded bg-current transition duration-300" :class="open && 'top-1/2 rotate-45'"></span>
                        <span class="absolute inset-x-0 top-1/2 h-[1.5px] rounded bg-current transition duration-300" :class="open && 'opacity-0'"></span>
                        <span class="absolute inset-x-0 bottom-0 h-[1.5px] rounded bg-current transition duration-300" :class="open && 'bottom-auto top-1/2 -rotate-45'"></span>
                    </span>
                </button>
            </div>
        </div>
    </div>

    {{-- Search overlay --}}
    <div x-cloak x-show="search" class="fixed inset-0 z-50" role="dialog" aria-modal="true" aria-label="{{ __('ui.nav.search') }}">
        <div x-show="search" x-transition.opacity class="absolute inset-0 bg-primary-900/40 backdrop-blur-sm" @click="search = false"></div>
        <div x-show="search"
             x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 -translate-y-6" x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition ease-in duration-200" x-transition:leave-end="opacity-0 -translate-y-4"
             class="relative mx-auto mt-24 w-[min(92vw,42rem)]">
            <form action="{{ r('products.index') }}" method="GET" class="flex items-center gap-3 rounded-full bg-white p-2 ps-6 shadow-lift">
                <svg class="h-5 w-5 shrink-0 text-primary-800/40" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.35-4.35M10.5 18a7.5 7.5 0 1 1 0-15 7.5 7.5 0 0 1 0 15Z"/></svg>
                <label for="header-search" class="sr-only">{{ __('ui.nav.search') }}</label>
                <input x-ref="searchInput" id="header-search" type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('ui.nav.search_placeholder') }}"
                       class="min-w-0 flex-1 border-0 bg-transparent p-0 text-base text-primary-800 placeholder:text-primary-800/40 focus:ring-0">
                <button type="submit" class="btn-primary btn-sm">{{ __('ui.nav.search') }}</button>
            </form>
        </div>
    </div>

    {{-- Mobile drawer --}}
    <div x-cloak x-show="open" class="fixed inset-0 z-50 xl:hidden" role="dialog" aria-modal="true" aria-label="{{ __('ui.nav.menu') }}">
        <div x-show="open" x-transition.opacity.duration.300ms class="absolute inset-0 bg-primary-900/40 backdrop-blur-sm" @click="open = false"></div>
        <div x-show="open"
             x-transition:enter="transition ease-out-expo duration-500" x-transition:enter-start="ltr:translate-x-full rtl:-translate-x-full" x-transition:enter-end="translate-x-0"
             x-transition:leave="transition ease-in duration-300" x-transition:leave-start="translate-x-0" x-transition:leave-end="ltr:translate-x-full rtl:-translate-x-full"
             class="absolute inset-y-0 end-0 flex w-[min(88vw,24rem)] flex-col overflow-y-auto bg-sand-50 shadow-lift">
            <div class="flex items-center justify-between border-b border-primary-800/5 px-6 py-4">
                <x-application-logo class="h-9 w-auto" />
                <button type="button" @click="open = false" class="flex h-10 w-10 items-center justify-center rounded-full transition hover:bg-primary-800/5" aria-label="{{ __('ui.nav.close') }}">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <nav class="flex-1 px-6 py-6">
                <ul class="space-y-1">
                    @foreach ($links as $i => $link)
                        <li x-show="open" x-transition:enter="transition ease-out duration-500" x-transition:enter-start="opacity-0 translate-y-3" x-transition:enter-end="opacity-100 translate-y-0" style="transition-delay: {{ 80 + $i * 50 }}ms">
                            <a href="{{ r($link['route']) }}" class="flex items-center justify-between rounded-2xl px-4 py-3.5 font-heading text-2xl transition {{ $link['active'] ? 'bg-white text-primary-800 shadow-sm' : 'text-primary-800/80 hover:bg-white/70' }}">
                                {{ $link['label'] }}
                                <svg class="h-5 w-5 text-primary-800/30 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m9 5 7 7-7 7"/></svg>
                            </a>
                        </li>
                    @endforeach
                    @auth
                        @if (auth()->user()->canAccessAdmin())
                            <li><a href="{{ r('admin.dashboard') }}" class="block rounded-2xl px-4 py-3.5 font-heading text-2xl text-primary-800/80 hover:bg-white/70">{{ __('home.nav_admin') }}</a></li>
                        @endif
                    @endauth
                </ul>

                <div class="mt-8 border-t border-primary-800/5 pt-6">
                    <p class="eyebrow mb-3">{{ __('ui.nav.help') }}</p>
                    <ul class="grid grid-cols-2 gap-2 text-sm">
                        <li><a href="{{ r('size-guide') }}" class="block rounded-xl bg-white/60 px-3 py-2.5 text-primary-800/80">{{ __('ui.nav.size_guide') }}</a></li>
                        <li><a href="{{ r('shipping-returns') }}" class="block rounded-xl bg-white/60 px-3 py-2.5 text-primary-800/80">{{ __('ui.nav.shipping_returns') }}</a></li>
                        <li><a href="{{ r('faq') }}" class="block rounded-xl bg-white/60 px-3 py-2.5 text-primary-800/80">{{ __('footer.links.faq') }}</a></li>
                        <li><a href="{{ r('orders.lookup') }}" class="block rounded-xl bg-white/60 px-3 py-2.5 text-primary-800/80">{{ __('footer.links.find_order') }}</a></li>
                    </ul>
                </div>

                @auth
                    <div class="mt-8 rounded-2xl bg-white p-4 shadow-sm">
                        <p class="font-semibold text-primary-800">{{ Auth::user()->name }}</p>
                        <p class="text-sm text-primary-800/50">{{ Auth::user()->email }}</p>
                        <div class="mt-3 flex flex-wrap gap-2">
                            <a href="{{ r('profile.edit') }}" class="chip">{{ __('home.nav_profile') }}</a>
                            @if (Route::has('orders.index') && !Auth::user()->isAdmin())
                                <a href="{{ r('orders.index') }}" class="chip">{{ __('home.nav_orders') }}</a>
                            @endif
                            <form method="POST" action="{{ r('logout') }}">
                                @csrf
                                <button type="submit" class="chip text-error-dark">{{ __('home.nav_logout') }}</button>
                            </form>
                        </div>
                    </div>
                @endauth
            </nav>

            <div class="flex gap-2 border-t border-primary-800/5 px-6 py-4">
                @foreach ($languages as $code => $name)
                    <a href="{{ localizePath($code) }}" class="flex-1 rounded-full px-3 py-2 text-center text-sm transition {{ $locale === $code ? 'bg-primary-800 text-white' : 'bg-white text-primary-800/70' }}">{{ $name }}</a>
                @endforeach
            </div>
        </div>
    </div>
</header>
