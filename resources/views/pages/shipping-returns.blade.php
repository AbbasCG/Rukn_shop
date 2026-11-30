@php
    // policy_text() fills in :threshold, :rate, :min_days, :max_days and :return_days from config('shop').
    $email = config('shop.contact_email');
    $returnDays = (int) config('shop.returns.days');
    $returnSteps = [
        ['title' => policy_text('pages.shipping.step_1_title'), 'text' => policy_text('pages.shipping.step_1_text', ['email' => $email])],
        ['title' => policy_text('pages.shipping.step_2_title'), 'text' => policy_text('pages.shipping.step_2_text')],
        ['title' => policy_text('pages.shipping.step_3_title'), 'text' => policy_text('pages.shipping.step_3_text')],
        ['title' => policy_text('pages.shipping.step_4_title'), 'text' => policy_text('pages.shipping.step_4_text')],
    ];
    $arrow = 'M5 12h14m-6-6l6 6-6 6';
@endphp
<x-app-layout :title="__('pages.shipping.seo_title')" :description="policy_text('pages.shipping.seo_description')">
    {{-- Hero --}}
    <section class="relative isolate overflow-hidden bg-sand-100">
        <div class="absolute inset-0 -z-10 pattern-star opacity-60" aria-hidden="true"></div>
        <div class="absolute -start-24 bottom-0 -z-10 h-80 w-80 rounded-full bg-accent-300/25 blur-3xl" aria-hidden="true"></div>
        <div class="grain" aria-hidden="true"></div>
        <div class="container-x section-tight">
            <div class="max-w-3xl space-y-5 text-start">
                <p class="eyebrow" data-reveal="up">{{ __('pages.shipping.eyebrow') }}</p>
                <h1 class="display-lg" data-split>{{ __('pages.shipping.title') }}</h1>
                <p class="lead" data-reveal="up" data-reveal-delay="150">{{ policy_text('pages.shipping.intro') }}</p>
            </div>

            <dl class="mt-12 grid gap-4 sm:grid-cols-3" data-reveal-stagger="90">
                <div class="glass rounded-4xl p-6 text-start shadow-soft" data-reveal="up">
                    <dt class="text-sm text-primary-800/60">{{ __('pages.shipping.stat_free_label') }}</dt>
                    <dd class="mt-2 font-heading text-3xl text-primary-800"><bdi>{{ money(\App\Support\Shipping::freeThreshold()) }}</bdi></dd>
                </div>
                <div class="glass rounded-4xl p-6 text-start shadow-soft" data-reveal="up">
                    <dt class="text-sm text-primary-800/60">{{ __('pages.shipping.stat_delivery_label') }}</dt>
                    <dd class="mt-2 font-heading text-3xl text-primary-800">{{ policy_text('pages.shipping.stat_delivery_value') }}</dd>
                </div>
                <div class="glass rounded-4xl p-6 text-start shadow-soft" data-reveal="up">
                    <dt class="text-sm text-primary-800/60">{{ __('pages.shipping.stat_returns_label') }}</dt>
                    <dd class="mt-2 font-heading text-3xl text-primary-800"><span data-count-to="{{ $returnDays }}">{{ $returnDays }}</span> {{ __('pages.shipping.stat_returns_unit') }}</dd>
                </div>
            </dl>
        </div>
    </section>

    {{-- Shipping --}}
    <section id="shipping" class="section scroll-mt-24">
        <div class="container-x grid gap-12 lg:grid-cols-12 lg:gap-16">
            <div class="space-y-4 text-start lg:col-span-4" data-reveal="start">
                <p class="eyebrow">{{ __('pages.shipping.shipping_eyebrow') }}</p>
                <h2 class="display-md">{{ __('pages.shipping.shipping_title') }}</h2>
                <p class="text-primary-800/70">{{ policy_text('pages.shipping.shipping_text') }}</p>
            </div>

            <div class="space-y-6 lg:col-span-8">
                {{-- Costs --}}
                <div class="card overflow-hidden" data-reveal="up">
                    <table class="w-full text-start text-sm md:text-base">
                        <caption class="sr-only">{{ __('pages.shipping.costs_caption') }}</caption>
                        <thead class="bg-sand-100 text-primary-800/70">
                            <tr>
                                <th scope="col" class="px-6 py-4 text-start font-semibold">{{ __('pages.shipping.col_order') }}</th>
                                <th scope="col" class="px-6 py-4 text-start font-semibold">{{ __('pages.shipping.col_cost') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr class="border-t border-primary-800/10">
                                <td class="px-6 py-5 text-primary-800/80">{{ policy_text('pages.shipping.row_below') }}</td>
                                <td class="px-6 py-5 font-semibold text-primary-800"><bdi>{{ money(config('shop.shipping.flat_rate')) }}</bdi></td>
                            </tr>
                            <tr class="border-t border-primary-800/10 bg-oud-300/10">
                                <td class="px-6 py-5 text-primary-800/80">{{ policy_text('pages.shipping.row_above') }}</td>
                                <td class="px-6 py-5"><span class="badge-accent">{{ __('pages.shipping.free') }}</span></td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="grid gap-4 sm:grid-cols-2" data-reveal-stagger="80">
                    <div class="card p-6 text-start" data-reveal="up">
                        <svg class="h-7 w-7 text-accent-400" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 7h11v8H3zM14 10h4l3 3v2h-7z"/><circle cx="7" cy="17" r="1.5"/><circle cx="17" cy="17" r="1.5"/></svg>
                        <h3 class="mt-4 font-heading text-lg text-primary-800">{{ __('pages.shipping.nl_title') }}</h3>
                        <p class="mt-1 text-sm leading-relaxed text-primary-800/70">{{ policy_text('pages.shipping.nl_text') }}</p>
                    </div>
                    <div class="card p-6 text-start" data-reveal="up">
                        <svg class="h-7 w-7 text-accent-400" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 010 18M12 3a14 14 0 000 18"/></svg>
                        <h3 class="mt-4 font-heading text-lg text-primary-800">{{ __('pages.shipping.eu_title') }}</h3>
                        <p class="mt-1 text-sm leading-relaxed text-primary-800/70">{{ policy_text('pages.shipping.eu_text') }}</p>
                    </div>
                    <div class="card p-6 text-start sm:col-span-2" data-reveal="up">
                        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <h3 class="font-heading text-lg text-primary-800">{{ __('pages.shipping.status_title') }}</h3>
                                <p class="mt-1 text-sm leading-relaxed text-primary-800/70">{{ __('pages.shipping.status_text') }}</p>
                            </div>
                            <a href="{{ r('orders.lookup') }}" class="btn-secondary btn-sm flex-shrink-0">{{ __('footer.links.find_order') }}</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Returns --}}
    <section id="returns" class="section relative scroll-mt-24 overflow-hidden bg-primary-800 text-primary-50">
        <div class="absolute inset-0 pattern-star opacity-25" aria-hidden="true"></div>
        <div class="absolute -end-32 top-10 h-96 w-96 rounded-full bg-accent-400/20 blur-3xl" aria-hidden="true"></div>
        <div class="grain" aria-hidden="true"></div>
        <div class="container-x relative">
            <div class="max-w-2xl space-y-4 text-start" data-reveal="up">
                <p class="eyebrow text-oud-300">{{ __('pages.shipping.returns_eyebrow') }}</p>
                <h2 class="font-heading text-display-md text-white">{{ policy_text('pages.shipping.returns_title') }}</h2>
                <p class="text-lg leading-relaxed text-primary-50/75">{{ policy_text('pages.shipping.returns_text') }}</p>
            </div>

            {{-- How-to timeline --}}
            <ol class="relative mt-14 grid gap-8 md:grid-cols-4 md:gap-6" data-reveal-stagger="110">
                <span class="absolute inset-x-0 top-6 hidden h-px bg-gradient-to-r from-oud-400/0 via-oud-400/60 to-oud-400/0 md:block" aria-hidden="true"></span>
                @foreach ($returnSteps as $i => $step)
                    <li class="relative flex gap-5 text-start md:flex-col md:gap-0" data-reveal="up">
                        <span class="relative z-10 inline-flex h-12 w-12 flex-shrink-0 items-center justify-center rounded-full border border-oud-400/60 bg-primary-900 font-heading text-lg text-oud-300 shadow-glow">{{ $i + 1 }}</span>
                        <div class="md:mt-6">
                            <h3 class="font-heading text-lg text-white">{{ $step['title'] }}</h3>
                            <p class="mt-2 text-sm leading-relaxed text-primary-50/70">{{ $step['text'] }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>

            <div class="mt-14 flex flex-wrap gap-3" data-reveal="up">
                <a href="{{ r('withdrawal-form') }}" class="btn-accent btn-shine" data-magnetic>{{ __('pages.shipping.withdrawal_button') }}</a>
                <a href="{{ r('terms-of-service') }}#terms-5" class="btn-outline-light">{{ __('pages.shipping.terms_button') }}</a>
            </div>
            <p class="mt-6 max-w-2xl text-sm text-primary-50/55">{{ __('pages.shipping.refund_note') }}</p>
        </div>
    </section>

    {{-- Still a question? --}}
    <section class="section-tight">
        <div class="container-x">
            <div class="grid gap-4 md:grid-cols-3" data-reveal-stagger="80">
                @foreach ([
                    ['href' => r('orders.lookup'), 'title' => __('footer.links.find_order'), 'text' => __('pages.shipping.help_lookup')],
                    ['href' => r('faq') . '#faq-returns', 'title' => __('footer.links.faq'), 'text' => __('pages.shipping.help_faq')],
                    ['href' => r('contact'), 'title' => __('footer.links.contact'), 'text' => __('pages.shipping.help_contact')],
                ] as $link)
                    <a href="{{ $link['href'] }}" class="card card-hover group flex items-center justify-between gap-4 p-6 text-start" data-reveal="up">
                        <span>
                            <span class="block font-heading text-lg text-primary-800 group-hover:text-accent-500">{{ $link['title'] }}</span>
                            <span class="mt-1 block text-sm text-primary-800/65">{{ $link['text'] }}</span>
                        </span>
                        <svg class="h-5 w-5 flex-shrink-0 text-primary-800/40 transition-transform group-hover:translate-x-1 rtl:rotate-180 rtl:group-hover:-translate-x-1" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $arrow }}"/></svg>
                    </a>
                @endforeach
            </div>
        </div>
    </section>
</x-app-layout>
