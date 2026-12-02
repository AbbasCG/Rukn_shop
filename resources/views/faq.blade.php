@php
    // Question => category tab. #faq-<key> in the URL opens that question (used by the footer links).
    $faqItems = [
        'shipping' => 'delivery',
        'tracking' => 'delivery',
        'returns' => 'returns',
        'exchange' => 'returns',
        'modify' => 'returns',
        'payment' => 'payment',
        'support' => 'help',
    ];
    $categories = ['all', 'delivery', 'returns', 'payment', 'help'];
    $faq = collect($faqItems)->map(fn ($category, $key) => [
        'category' => $category,
        'q' => policy_text("faq.items.$key.q"),
        'a' => policy_text($key === 'payment' ? \App\Support\Payments::textKey('faq.items.payment.a') : "faq.items.$key.a"),
    ]);
    $searchIndex = $faq->map(fn ($item) => [
        'category' => $item['category'],
        'text' => mb_strtolower($item['q'] . ' ' . $item['a']),
    ]);
@endphp
@push('structured-data')
    <script type="application/ld+json">{!! json_encode([
        '@context' => 'https://schema.org',
        '@type' => 'FAQPage',
        'mainEntity' => $faq->values()->map(fn ($item) => [
            '@type' => 'Question',
            'name' => $item['q'],
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => $item['a']],
        ])->all(),
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
@endpush
<x-app-layout :title="__('seo.faq_title')" :description="__('seo.faq_description')">
    <div
        x-data="{
            items: @js($searchIndex),
            open: location.hash.startsWith('#faq-') ? location.hash.slice(5) : 'shipping',
            q: '',
            tab: 'all',
            visible(key) {
                const item = this.items[key];
                const query = this.q.trim().toLowerCase();
                return (this.tab === 'all' || this.tab === item.category) && (query === '' || item.text.includes(query));
            },
            get anyVisible() { return Object.keys(this.items).some((key) => this.visible(key)); },
        }"
        @hashchange.window="if (location.hash.startsWith('#faq-')) { tab = 'all'; q = ''; open = location.hash.slice(5) }"
    >
        {{-- Hero with search --}}
        <section class="relative isolate overflow-hidden bg-sand-100">
            <div class="absolute inset-0 -z-10 pattern-star opacity-70" aria-hidden="true"></div>
            <div class="absolute -end-20 -top-20 -z-10 h-80 w-80 rounded-full bg-oud-300/30 blur-3xl" aria-hidden="true"></div>
            <div class="grain" aria-hidden="true"></div>
            <div class="container-x section-tight">
                <div class="mx-auto max-w-3xl space-y-6 text-center">
                    <p class="eyebrow justify-center" data-reveal="up">{{ __('faq.eyebrow') }}</p>
                    <h1 class="display-lg" data-split>{{ __('faq.title') }}</h1>
                    <p class="lead" data-reveal="up" data-reveal-delay="150">{{ __('faq.subtitle') }}</p>

                    <div class="relative mx-auto max-w-xl pt-2" data-reveal="up" data-reveal-delay="250">
                        <label for="faq-search" class="sr-only">{{ __('faq.search_label') }}</label>
                        <svg class="pointer-events-none absolute start-5 top-1/2 mt-1 h-5 w-5 -translate-y-1/2 text-primary-800/40" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="M20 20l-3.5-3.5"/></svg>
                        <input id="faq-search" type="search" x-model.debounce.150ms="q" autocomplete="off"
                               placeholder="{{ __('faq.search_placeholder') }}"
                               class="field h-14 rounded-full ps-14 pe-5 shadow-soft">
                    </div>
                </div>
            </div>
        </section>

        <section class="section-tight">
            <div class="container-x">
                <div class="mx-auto max-w-3xl">
                    {{-- Category tabs --}}
                    <div class="-mx-4 mb-8 overflow-x-auto px-4 pb-1" role="tablist" aria-label="{{ __('faq.categories_label') }}">
                        <div class="flex w-max gap-2">
                            @foreach ($categories as $category)
                                <button type="button" role="tab"
                                        @click="tab = '{{ $category }}'"
                                        :aria-selected="(tab === '{{ $category }}').toString()"
                                        :class="tab === '{{ $category }}' ? 'bg-primary-800 text-primary-50 border-primary-800' : 'bg-white/70 text-primary-800 border-primary-800/10 hover:border-primary-800/30'"
                                        class="rounded-full border px-5 py-2.5 text-sm font-medium transition">
                                    {{ __("faq.categories.$category") }}
                                </button>
                            @endforeach
                        </div>
                    </div>

                    {{-- Accordion (rendered server-side) --}}
                    <div class="space-y-3">
                        @foreach ($faq as $key => $item)
                            <div id="faq-{{ $key }}" x-show="visible('{{ $key }}')" class="card scroll-mt-28 overflow-hidden transition-shadow"
                                 :class="open === '{{ $key }}' ? 'shadow-lift' : ''">
                                <button
                                    type="button"
                                    @click="open = open === '{{ $key }}' ? null : '{{ $key }}'"
                                    :aria-expanded="(open === '{{ $key }}').toString()"
                                    aria-controls="faq-{{ $key }}-answer"
                                    class="flex w-full items-center justify-between gap-4 px-6 py-5 text-start"
                                >
                                    <span class="flex-1 font-heading text-base text-primary-800 md:text-lg">{{ $item['q'] }}</span>
                                    <span class="inline-flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-full border border-primary-800/10 transition duration-300"
                                          :class="open === '{{ $key }}' ? 'rotate-45 bg-accent-400 border-accent-400 text-white' : 'text-primary-800'">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M12 5v14M5 12h14"/></svg>
                                    </span>
                                </button>
                                <div id="faq-{{ $key }}-answer" x-show="open === '{{ $key }}'" x-cloak x-transition.opacity.duration.250ms>
                                    <p class="px-6 pb-6 leading-relaxed text-primary-800/75">{{ $item['a'] }}</p>
                                </div>
                            </div>
                        @endforeach

                        <div x-show="!anyVisible" x-cloak class="card p-10 text-center" role="status">
                            <p class="font-heading text-lg text-primary-800">{{ __('faq.no_results') }}</p>
                            <button type="button" @click="q = ''; tab = 'all'" class="btn-ghost btn-sm mt-4">{{ __('faq.clear_search') }}</button>
                        </div>
                    </div>

                    {{-- More help --}}
                    <div class="mt-10 grid gap-4 sm:grid-cols-2" data-reveal-stagger="80">
                        <a href="{{ r('shipping-returns') }}" class="card card-hover group p-6 text-start" data-reveal="up">
                            <p class="font-heading text-lg text-primary-800 group-hover:text-accent-500">{{ __('ui.nav.shipping_returns') }}</p>
                            <p class="mt-1 text-sm text-primary-800/65">{{ __('faq.shipping_returns_text') }}</p>
                        </a>
                        <a href="{{ r('size-guide') }}" class="card card-hover group p-6 text-start" data-reveal="up">
                            <p class="font-heading text-lg text-primary-800 group-hover:text-accent-500">{{ __('ui.nav.size_guide') }}</p>
                            <p class="mt-1 text-sm text-primary-800/65">{{ __('faq.size_guide_text') }}</p>
                        </a>
                    </div>
                </div>
            </div>
        </section>

        {{-- CTA --}}
        <section class="pb-20 md:pb-28">
            <div class="container-x">
                <div class="relative mx-auto max-w-3xl overflow-hidden rounded-5xl bg-primary-800 p-8 text-primary-50 shadow-lift sm:p-12" data-reveal="zoom">
                    <div class="absolute inset-0 pattern-star opacity-25" aria-hidden="true"></div>
                    <div class="relative flex flex-col gap-6 sm:flex-row sm:items-center sm:justify-between">
                        <div class="space-y-2 text-start">
                            <h2 class="font-heading text-2xl text-white">{{ __('faq.still_need_help') }}</h2>
                            <p class="text-sm text-primary-50/70">{{ __('faq.still_need_help_text') }}</p>
                        </div>
                        <a href="{{ r('contact') }}" class="btn-accent btn-shine flex-shrink-0" data-magnetic>{{ __('faq.contact_us') }}</a>
                    </div>
                </div>
            </div>
        </section>
    </div>
</x-app-layout>
