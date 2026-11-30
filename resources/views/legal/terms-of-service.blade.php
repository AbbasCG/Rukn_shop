@php
    $who = ['name' => config('shop.business.name'), 'email' => config('shop.contact_email')];
    $sections = [];
    foreach (range(1, 10) as $n) {
        $sections["terms-$n"] = __("legal.terms.section_{$n}_title");
    }
    $h2 = 'font-heading text-2xl md:text-3xl text-primary-800 mb-4';
@endphp
<x-app-layout :title="__('seo.terms_title')" :description="__('seo.terms_description')">
    @include('legal.partials.hero', [
        'title' => __('legal.terms.title'),
        'meta' => __('legal.terms.last_updated') . ': ' . \Carbon\Carbon::parse('2026-11-26')->locale(app()->getLocale())->isoFormat('D MMMM YYYY'),
    ])

    <div class="container-x py-12 md:py-16">
        <div class="grid gap-10 lg:grid-cols-12 lg:gap-14">
            @include('legal.partials.toc', ['sections' => $sections])

            <article class="min-w-0 card space-y-12 p-6 text-start leading-[1.85] text-primary-800/80 sm:p-10 md:p-12 lg:col-span-8 xl:col-span-9">
                <!-- Introduction -->
                <div class="border-b border-primary-800/10 pb-10 text-lg text-primary-800/85">
                    <p>{{ policy_text('legal.terms.intro', $who) }}</p>
                </div>

                <section id="terms-1" class="scroll-mt-28">
                    <h2 class="{{ $h2 }}">{{ __('legal.terms.section_1_title') }}</h2>
                    <p>{{ __('legal.terms.section_1_content') }}</p>
                </section>

                <section id="terms-2" class="scroll-mt-28">
                    <h2 class="{{ $h2 }}">{{ __('legal.terms.section_2_title') }}</h2>
                    <p>{{ policy_text('legal.terms.section_2_content', $who + ['vat' => \App\Support\Vat::rateLabel()]) }}</p>
                </section>

                <section id="terms-3" class="scroll-mt-28">
                    <h2 class="{{ $h2 }}">{{ __('legal.terms.section_3_title') }}</h2>
                    <p>{{ policy_text('legal.terms.section_3_content', $who) }}</p>
                </section>

                <section id="terms-4" class="scroll-mt-28">
                    <h2 class="{{ $h2 }}">{{ __('legal.terms.section_4_title') }}</h2>
                    <p>{{ policy_text('legal.terms.section_4_content') }}</p>
                </section>

                <section id="terms-5" class="scroll-mt-28">
                    <h2 class="{{ $h2 }}">{{ __('legal.terms.section_5_title') }}</h2>
                    <p>{{ policy_text('legal.terms.section_5_content', $who) }}</p>
                    <p class="mt-5">
                        <a href="{{ r('withdrawal-form') }}" class="inline-flex items-center gap-2 rounded-full border border-primary-800/15 bg-sand-50 px-5 py-2.5 text-sm font-semibold text-primary-800 transition hover:border-accent-400 hover:text-accent-500">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M7 3h7l5 5v13H7zM14 3v5h5M10 13h6M10 17h6"/></svg>
                            {{ __('footer.links.withdrawal') }}
                        </a>
                    </p>
                </section>

                @foreach (range(6, 10) as $n)
                    <section id="terms-{{ $n }}" class="scroll-mt-28">
                        <h2 class="{{ $h2 }}">{{ __("legal.terms.section_{$n}_title") }}</h2>
                        <p>{{ policy_text("legal.terms.section_{$n}_content", $who) }}</p>
                    </section>
                @endforeach
            </article>
        </div>

        <!-- Back to Home -->
        <div class="mt-12 text-center">
            <a href="{{ r('home') }}" class="inline-flex items-center gap-2 font-semibold text-primary-800 transition-colors hover:text-accent-500">
                <svg class="h-5 w-5 rtl:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                <span>{{ __('Back to Home') }}</span>
            </a>
        </div>
    </div>
</x-app-layout>
