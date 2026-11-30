<x-app-layout :title="__('seo.profile_title')" :noindex="true">
    @php
        $showTwoFactor = $user->canAccessAdmin();
        $firstName = \Illuminate\Support\Str::of($user->name)->trim()->explode(' ')->first() ?: $user->name;

        $sections = array_filter([
            ['id' => 'personal', 'label' => __('profile.nav.personal'), 'icon' => 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm-7.5 8.5a7.5 7.5 0 0 1 15 0'],
            ['id' => 'address', 'label' => __('profile.nav.address'), 'icon' => 'M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21Zm0-9a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5Z'],
            ['id' => 'preferences', 'label' => __('profile.nav.preferences'), 'icon' => 'M4 7h10M18 7h2M4 17h4M12 17h8M16 9.5a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5ZM10 19.5a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5Z'],
            ['id' => 'change-password', 'label' => __('profile.nav.password'), 'icon' => 'M6.5 10.5h11a1.5 1.5 0 0 1 1.5 1.5v7a1.5 1.5 0 0 1-1.5 1.5h-11A1.5 1.5 0 0 1 5 19v-7a1.5 1.5 0 0 1 1.5-1.5Zm2-0V7.5a3.5 3.5 0 0 1 7 0v3'],
            $showTwoFactor ? ['id' => 'two-factor', 'label' => __('profile.nav.two_factor'), 'icon' => 'M12 3 4.5 6v5.5c0 4.6 3.2 8.4 7.5 9.5 4.3-1.1 7.5-4.9 7.5-9.5V6L12 3Zm-3 9 2 2 4-4'] : null,
            ['id' => 'delete-account', 'label' => __('profile.nav.delete'), 'icon' => 'M5 7h14M10 11v6M14 11v6M6.5 7l.8 12a1.5 1.5 0 0 0 1.5 1.4h6.4a1.5 1.5 0 0 0 1.5-1.4l.8-12M9.5 7V4.5h5V7'],
        ]);
    @endphp

    {{-- Account header --}}
    <section class="relative isolate overflow-hidden border-b border-primary-800/5 bg-sand-100/60">
        <div class="absolute inset-0 -z-10 pattern-star opacity-60" aria-hidden="true"></div>
        <div class="absolute -top-24 end-[-6rem] -z-10 h-72 w-72 rounded-full bg-oud-300/25 blur-3xl" aria-hidden="true"></div>

        <div class="container-x flex flex-col gap-6 py-10 sm:flex-row sm:items-center sm:justify-between md:py-14">
            <div class="flex items-center gap-5" data-reveal="up">
                <div class="relative h-16 w-16 shrink-0 sm:h-20 sm:w-20">
                    <div class="absolute -inset-1.5 rounded-full border border-oud-400/50" aria-hidden="true"></div>
                    <div class="relative flex h-full w-full items-center justify-center overflow-hidden rounded-full bg-primary-800 font-heading text-2xl text-primary-50">
                        @if ($user->avatar)
                            <img src="{{ $user->avatarUrl() }}" alt="" class="h-full w-full object-cover">
                        @else
                            <span aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                        @endif
                    </div>
                </div>
                <div class="min-w-0">
                    <p class="eyebrow">{{ __('profile.eyebrow') }}</p>
                    <h1 class="mt-2 truncate font-heading text-3xl text-primary-800 sm:text-4xl">{{ __('profile.hello', ['name' => $firstName]) }}</h1>
                    <p class="mt-1 text-sm text-primary-800/60">
                        {{ __('profile.subtitle') }}
                        @if ($user->created_at)
                            <span class="whitespace-nowrap">· {{ __('profile.member_since', ['date' => $user->created_at->translatedFormat('F Y')]) }}</span>
                        @endif
                    </p>
                </div>
            </div>

            <a href="{{ r('orders.index') }}" class="btn-secondary btn-sm self-start sm:self-auto" data-reveal="up" data-reveal-delay="120">
                {{ __('profile.sections.orders_cta') }}
                <svg class="h-4 w-4 rtl:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6" /></svg>
            </a>
        </div>
    </section>

    <div class="container-x py-10 md:py-14"
        x-data="{
            active: 'personal',
            init() {
                if (! ('IntersectionObserver' in window)) return;
                const io = new IntersectionObserver((entries) => {
                    entries.forEach((e) => { if (e.isIntersecting) this.active = e.target.id });
                }, { rootMargin: '-30% 0px -60% 0px' });
                document.querySelectorAll('[data-account-section]').forEach((el) => io.observe(el));
            }
        }">
        <div class="grid gap-8 lg:grid-cols-[16rem_minmax(0,1fr)] lg:gap-12">

            {{-- Section navigation: chips on mobile, sticky sidebar on desktop --}}
            <aside class="lg:sticky lg:top-28 lg:self-start">
                <nav aria-label="{{ __('profile.nav.label') }}" class="-mx-4 overflow-x-auto px-4 pb-1 sm:-mx-6 sm:px-6 lg:mx-0 lg:overflow-visible lg:px-0">
                    <ul class="flex gap-2 lg:flex-col lg:gap-1">
                        @foreach ($sections as $section)
                            <li class="shrink-0">
                                <a href="#{{ $section['id'] }}"
                                    class="flex items-center gap-3 whitespace-nowrap rounded-full border px-4 py-2.5 text-sm font-medium transition focus:outline-none focus-visible:ring-2 focus-visible:ring-accent-400/60 lg:rounded-2xl lg:border-transparent"
                                    :class="active === '{{ $section['id'] }}' ? 'border-primary-800 bg-primary-800 text-primary-50 lg:shadow-soft' : 'border-primary-800/10 bg-white text-primary-800/75 hover:text-primary-800 lg:bg-transparent lg:hover:bg-white'"
                                    :aria-current="active === '{{ $section['id'] }}' ? 'true' : null">
                                    <svg class="h-[18px] w-[18px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $section['icon'] }}" /></svg>
                                    {{ $section['label'] }}
                                </a>
                            </li>
                        @endforeach
                        <li class="shrink-0 lg:mt-3 lg:border-t lg:border-primary-800/10 lg:pt-3">
                            <a href="{{ r('orders.index') }}" class="flex items-center gap-3 whitespace-nowrap rounded-full border border-primary-800/10 bg-white px-4 py-2.5 text-sm font-medium text-primary-800/75 transition hover:text-primary-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-accent-400/60 lg:rounded-2xl lg:border-transparent lg:bg-transparent lg:hover:bg-white">
                                <svg class="h-[18px] w-[18px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 7h12l-1 13H7L6 7Zm3 0a3 3 0 0 1 6 0" /></svg>
                                {{ __('profile.nav.orders') }}
                            </a>
                        </li>
                        <li class="shrink-0">
                            <form method="POST" action="{{ r('logout') }}">
                                @csrf
                                <button type="submit" class="flex w-full items-center gap-3 whitespace-nowrap rounded-full border border-primary-800/10 bg-white px-4 py-2.5 text-start text-sm font-medium text-primary-800/75 transition hover:text-accent-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-accent-400/60 lg:rounded-2xl lg:border-transparent lg:bg-transparent lg:hover:bg-white">
                                    <svg class="h-[18px] w-[18px] shrink-0 rtl:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3M10 16l4-4-4-4M14 12H4" /></svg>
                                    {{ __('profile.nav.logout') }}
                                </button>
                            </form>
                        </li>
                    </ul>
                </nav>
            </aside>

            {{-- Section cards --}}
            <div class="min-w-0 space-y-6">
                @if (session('status') === 'profile-updated')
                    <x-auth-session-status :status="__('profile.status')" />
                @endif

                @include('profile.partials.update-profile-information-form')

                @include('profile.partials.update-password-form')

                @if ($showTwoFactor)
                    @include('profile.partials.two-factor-form')
                @endif

                {{-- Orders shortcut --}}
                <section class="relative isolate overflow-hidden rounded-3xl bg-primary-800 p-6 text-primary-50 sm:p-8" aria-labelledby="orders-title">
                    <div class="absolute inset-0 -z-10 pattern-star opacity-40" aria-hidden="true"></div>
                    <div class="flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h2 id="orders-title" class="font-heading text-2xl text-white">{{ __('profile.sections.orders_title') }}</h2>
                            <p class="mt-1 text-sm text-primary-50/70">{{ __('profile.sections.orders_text') }}</p>
                        </div>
                        <a href="{{ r('orders.index') }}" class="btn-light shrink-0">
                            {{ __('profile.sections.orders_cta') }}
                            <svg class="h-4 w-4 rtl:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6" /></svg>
                        </a>
                    </div>
                </section>

                @include('profile.partials.delete-user-form')
            </div>
        </div>
    </div>
</x-app-layout>
