@php
    $socialAccounts = [
        'instagram' => ['label' => 'Instagram', 'path' => 'M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zM5.838 12a6.162 6.162 0 1112.324 0 6.162 6.162 0 01-12.324 0zM12 16a4 4 0 110-8 4 4 0 010 8zm4.965-10.322a1.44 1.44 0 110-2.881 1.44 1.44 0 010 2.881z'],
        'facebook' => ['label' => 'Facebook', 'path' => 'M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z'],
        'x' => ['label' => 'X', 'path' => 'M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z'],
        'tiktok' => ['label' => 'TikTok', 'path' => 'M12.525.02c1.31-.02 2.61-.01 3.91-.02.08 1.53.63 3.09 1.75 4.17 1.12 1.11 2.7 1.62 4.24 1.79v4.03c-1.44-.05-2.89-.35-4.2-.97-.57-.26-1.1-.59-1.62-.93-.01 2.92.01 5.84-.02 8.75-.08 1.4-.54 2.79-1.35 3.94-1.31 1.92-3.58 3.17-5.91 3.21-1.43.08-2.86-.31-4.08-1.03-2.02-1.19-3.44-3.37-3.65-5.71-.02-.5-.03-1-.01-1.49.18-1.9 1.12-3.72 2.58-4.96 1.66-1.44 3.98-2.13 6.15-1.72.02 1.48-.04 2.96-.04 4.44-.99-.32-2.15-.23-3.02.37-.63.41-1.11 1.04-1.36 1.75-.21.51-.15 1.07-.14 1.61.24 1.64 1.82 3.02 3.5 2.87 1.12-.01 2.19-.66 2.77-1.61.19-.33.4-.67.41-1.06.1-1.79.06-3.57.07-5.36.01-4.03-.01-8.05.02-12.07z'],
    ];
    $socialAccounts = array_filter($socialAccounts, fn ($network) => filled(config('shop.social.' . $network)), ARRAY_FILTER_USE_KEY);
    $linkClass = 'text-primary-50/60 transition hover:text-white';
@endphp

<footer class="relative mt-auto overflow-hidden bg-primary-900 text-primary-50">
    <div class="pattern-star pointer-events-none absolute inset-0 opacity-40" aria-hidden="true"></div>
    <div class="pointer-events-none absolute -top-40 start-1/2 h-80 w-[60rem] -translate-x-1/2 rounded-full bg-accent-400/20 blur-3xl rtl:translate-x-1/2" aria-hidden="true"></div>

    <div class="container-x relative">
        {{-- Call to action --}}
        <div class="flex flex-col items-start justify-between gap-8 border-b border-white/10 py-16 md:flex-row md:items-end md:py-20" data-reveal>
            <div class="max-w-2xl">
                <p class="eyebrow text-oud-300">{{ __('ui.footer.made_with_care') }}</p>
                <h2 class="mt-5 font-heading text-display-md text-white">{{ __('ui.footer.cta_title') }}</h2>
                <p class="mt-4 text-lg text-primary-50/60">{{ __('ui.footer.cta_text') }}</p>
            </div>
            <a href="{{ r('products.index') }}" class="btn-accent btn-lg btn-shine shrink-0" data-magnetic>
                {{ __('ui.footer.cta_button') }}
                <svg class="h-4 w-4 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3"/></svg>
            </a>
        </div>

        <div class="grid grid-cols-2 gap-10 py-16 md:grid-cols-12">
            {{-- Brand --}}
            <div class="col-span-2 text-start md:col-span-4">
                <a href="{{ r('home') }}" class="inline-block transition-opacity hover:opacity-80">
                    <img src="{{ asset('images/Voll logo.svg') }}" alt="Rukn" class="h-12 w-auto">
                </a>
                <p class="mt-5 max-w-xs font-heading text-xl text-white/90">{{ __('ui.footer.tagline') }}</p>
                <p class="mt-3 max-w-sm text-sm leading-relaxed text-primary-50/60">{{ __('footer.brand.description') }}</p>

                @if ($socialAccounts)
                    <div class="mt-8">
                        <h4 class="mb-3 text-sm font-semibold text-white">{{ __('footer.sections.follow') }}</h4>
                        <div class="flex gap-2">
                            @foreach ($socialAccounts as $network => $account)
                                <a href="{{ config('shop.social.' . $network) }}" target="_blank" rel="noopener noreferrer" class="flex h-11 w-11 items-center justify-center rounded-full border border-white/10 bg-white/5 transition hover:-translate-y-0.5 hover:border-oud-400/60 hover:bg-white/10" aria-label="{{ $account['label'] }}">
                                    <svg class="h-4 w-4 text-white" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="{{ $account['path'] }}"/></svg>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            {{-- Shop --}}
            <div class="text-start md:col-span-2">
                <h4 class="mb-5 text-sm font-semibold text-white">{{ __('footer.sections.shop') }}</h4>
                <ul class="space-y-3 text-sm">
                    <li><a href="{{ r('products.index') }}" class="{{ $linkClass }}">{{ __('footer.links.all_products') }}</a></li>
                    <li><a href="{{ r('products.index', ['sort' => 'newest']) }}" class="{{ $linkClass }}">{{ __('footer.links.new_arrivals') }}</a></li>
                    <li><a href="{{ r('products.index', ['sort' => 'popular']) }}" class="{{ $linkClass }}">{{ __('footer.links.bestsellers') }}</a></li>
                    <li><a href="{{ r('mabkharas') }}" class="{{ $linkClass }}">{{ __('ui.nav.mabkharas') }}</a></li>
                    <li><a href="{{ r('collections') }}" class="{{ $linkClass }}">{{ __('ui.nav.collections') }}</a></li>
                </ul>
            </div>

            {{-- Discover --}}
            <div class="text-start md:col-span-2">
                <h4 class="mb-5 text-sm font-semibold text-white">{{ __('ui.footer.discover') }}</h4>
                <ul class="space-y-3 text-sm">
                    <li><a href="{{ r('about') }}" class="{{ $linkClass }}">{{ __('home.nav_about') }}</a></li>
                    <li><a href="{{ r('bakhoor-guide') }}" class="{{ $linkClass }}">{{ __('ui.nav.bakhoor_guide') }}</a></li>
                    <li><a href="{{ r('size-guide') }}" class="{{ $linkClass }}">{{ __('ui.nav.size_guide') }}</a></li>
                    @if (\Illuminate\Support\Facades\Cache::remember('blog:has-posts', 600, fn () => \App\Models\Post::published()->exists()))
                        <li><a href="{{ r('blog.index') }}" class="{{ $linkClass }}">{{ __('ai_tools.blog.public_title') }}</a></li>
                    @endif
                </ul>
            </div>

            {{-- Support --}}
            <div class="text-start md:col-span-4">
                <h4 class="mb-5 text-sm font-semibold text-white">{{ __('footer.sections.support') }}</h4>
                <ul class="grid grid-cols-1 gap-3 text-sm sm:grid-cols-2">
                    <li><a href="{{ r('contact') }}" class="{{ $linkClass }}">{{ __('footer.links.contact') }}</a></li>
                    <li><a href="{{ r('shipping-returns') }}" class="{{ $linkClass }}">{{ __('footer.links.shipping') }}</a></li>
                    <li><a href="{{ r('shipping-returns') }}#returns" class="{{ $linkClass }}">{{ __('footer.links.returns') }}</a></li>
                    <li><a href="{{ r('orders.lookup') }}" class="{{ $linkClass }}">{{ __('footer.links.find_order') }}</a></li>
                    <li><a href="{{ r('faq') }}" class="{{ $linkClass }}">{{ __('footer.links.faq') }}</a></li>
                </ul>
            </div>
        </div>

        {{-- Newsletter sign-up (double opt-in: a confirmation email follows) --}}
        <div class="relative mb-12 overflow-hidden rounded-4xl border border-white/10 bg-white/[0.04] p-6 md:flex md:items-center md:justify-between md:gap-10 md:p-10">
            <div class="text-start">
                <h4 class="font-heading text-2xl text-white">{{ __('newsletter.footer.title') }}</h4>
                <p class="mt-2 text-sm text-primary-50/60">{{ __('newsletter.footer.text') }}</p>
            </div>
            <form method="POST" action="{{ r('newsletter.subscribe') }}" class="mt-6 flex w-full gap-2 rounded-full border border-white/10 bg-white/5 p-1.5 md:mt-0 md:max-w-md">
                @csrf
                <label for="newsletter-email" class="sr-only">{{ __('newsletter.footer.placeholder') }}</label>
                <input id="newsletter-email" type="email" name="email" required maxlength="255" autocomplete="email" dir="ltr"
                       value="{{ auth()->user()?->email }}" placeholder="{{ __('newsletter.footer.placeholder') }}"
                       class="min-w-0 flex-1 border-0 bg-transparent px-4 text-sm text-white placeholder-white/40 focus:ring-0">
                {{-- Honeypot: hidden from people, filled in by bots --}}
                <input type="text" name="website" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true">
                <button type="submit" class="rounded-full bg-white px-6 py-2.5 text-sm font-semibold text-primary-800 transition hover:bg-oud-300">{{ __('newsletter.footer.button') }}</button>
            </form>
        </div>
        @error('email', 'newsletter')<p class="-mt-8 mb-8 text-sm text-red-300">{{ $message }}</p>@enderror

        {{-- Bottom --}}
        <div class="flex flex-col items-center justify-between gap-6 border-t border-white/10 py-8 text-sm text-primary-50/50 md:flex-row">
            <p>{{ __('footer.copyright', ['year' => date('Y')]) }}</p>
            <div class="flex flex-wrap items-center justify-center gap-x-6 gap-y-2">
                <a href="{{ r('privacy-policy') }}" class="transition hover:text-white">{{ __('footer.links.privacy') }}</a>
                <a href="{{ r('terms-of-service') }}" class="transition hover:text-white">{{ __('footer.links.terms') }}</a>
                <a href="{{ r('cookies') }}" class="transition hover:text-white">{{ __('footer.links.cookies') }}</a>
                <a href="{{ r('withdrawal-form') }}" class="transition hover:text-white">{{ __('footer.links.withdrawal') }}</a>
            </div>
            <div class="flex items-center gap-2" aria-label="{{ __('ui.footer.payments') }}">
                @foreach (array_filter([
                    \App\Support\Payments::onlineEnabled() ? 'iDEAL' : null,
                    \App\Support\Payments::onlineEnabled() ? 'Visa' : null,
                    \App\Support\Payments::onlineEnabled() ? 'Mastercard' : null,
                    \App\Support\Payments::codEnabled() ? __('ui.footer.cod') : null,
                ]) as $method)
                    <span class="rounded-md border border-white/10 bg-white/5 px-2 py-1 text-[10px] font-semibold tracking-wide text-white/70">{{ $method }}</span>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Oversized wordmark --}}
    <div class="pointer-events-none relative select-none overflow-hidden" aria-hidden="true">
        <p class="whitespace-nowrap text-center font-heading leading-none text-white/[0.04]" style="font-size: clamp(4rem, 15vw, 14rem); margin-bottom: -0.18em;">RUKN · ركن</p>
    </div>
</footer>
