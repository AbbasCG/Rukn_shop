@php
    // Update this date whenever the policy text or the services used change.
    $updated = \Carbon\Carbon::parse('2026-12-02')->locale(app()->getLocale())->isoFormat('D MMMM YYYY');
    $business = config('shop.business');
    $email = config('shop.contact_email');
    $online = \App\Support\Payments::onlineEnabled();
    $r2 = config('shop.media_disk') === 'r2';
    $p = fn (string $key, array $replace = []) => __('legal.privacy.' . $key, $replace + ['name' => $business['name'], 'email' => $email]);

    $collected = array_values(array_filter([
        ['title' => $p('what_order_title'), 'text' => $p('what_order')],
        ['title' => $p('what_account_title'), 'text' => $p('what_account')],
        ['title' => $p('what_contact_title'), 'text' => $p('what_contact')],
        ['title' => $p('what_review_title'), 'text' => $p('what_review')],
        ['title' => $p('what_stock_title'), 'text' => $p('what_stock')],
        ['title' => $p('what_newsletter_title'), 'text' => $p('what_newsletter')],
        ['title' => $p('what_payment_title'), 'text' => $online ? $p('what_payment_online') : $p('what_payment_cod')],
        ['title' => $p('what_stats_title'), 'text' => $p('what_stats')],
        ['title' => $p('what_technical_title'), 'text' => $p('what_technical')],
    ]));

    $recipients = array_values(array_filter([
        ['title' => $p('share_hosting_title'), 'text' => $p('share_hosting')],
        ['title' => $p('share_email_title'), 'text' => $p('share_email')],
        $online ? ['title' => 'Mollie', 'text' => $p('share_mollie')] : null,
        $r2 ? ['title' => 'Cloudflare', 'text' => $p('share_cloudflare')] : null,
        ['title' => $p('share_carrier_title'), 'text' => $p('share_carrier')],
        \App\Support\Ai\Ai::enabled() ? ['title' => 'Anthropic', 'text' => $p('share_ai') . ((\App\Support\Ai\Ai::on('assistant') || \App\Support\Ai\Ai::on('smart_search')) ? ' ' . $p('share_ai_shop') : '')] : null,
        ['title' => $p('share_links_title'), 'text' => $p('share_links')],
    ]));

    $sections = [
        'privacy-who' => $p('who_title'),
        'privacy-what' => $p('what_title'),
        'privacy-why' => $p('why_title'),
        'privacy-share' => $p('share_title'),
        'privacy-keep' => $p('keep_title'),
        'privacy-security' => $p('security_title'),
        'privacy-rights' => $p('rights_title'),
        'privacy-changes' => $p('changes_title'),
    ];
@endphp
<x-app-layout :title="__('seo.privacy_title')" :description="__('seo.privacy_description')">
    @include('legal.partials.hero', ['title' => __('legal.privacy.title'), 'meta' => __('legal.privacy.last_updated') . ': ' . $updated])

    <div class="container-x py-12 md:py-16">
      <div class="grid gap-10 lg:grid-cols-12 lg:gap-14">
        @include('legal.partials.toc', ['sections' => $sections])

        <article class="min-w-0 lg:col-span-8 xl:col-span-9 card p-6 sm:p-10 md:p-12 space-y-12 text-start text-primary-800/80 leading-[1.85]">
            <div class="space-y-3 text-lg text-primary-800/85">
                <p>{{ $p('intro') }}</p>
                @if (app()->getLocale() !== 'nl')
                    <p class="text-sm text-primary-800/55">{{ $p('translation_note') }}</p>
                @endif
            </div>

            {{-- 1. Who is responsible --}}
            <section id="privacy-who" class="scroll-mt-28">
                <h2 class="font-heading text-2xl md:text-3xl text-primary-800 mb-4">{{ $p('who_title') }}</h2>
                <p>{{ $p('who_text') }}</p>
                <div class="mt-3 rounded-2xl border border-oud-300/40 bg-sand-50 p-5 text-sm space-y-1">
                    <p class="font-semibold text-primary-800"><bdi>{{ $business['name'] }}</bdi></p>
                    @if ($business['address'])
                        <p><bdi>{{ $business['address'] }}</bdi></p>
                    @endif
                    @if ($business['kvk'])
                        <p>{{ __('legal.withdrawal.kvk') }}: <span dir="ltr">{{ $business['kvk'] }}</span></p>
                    @endif
                    <p><a href="mailto:{{ $email }}" class="underline" dir="ltr">{{ $email }}</a></p>
                </div>
            </section>

            {{-- 2. What we collect --}}
            <section id="privacy-what" class="scroll-mt-28">
                <h2 class="font-heading text-2xl md:text-3xl text-primary-800 mb-4">{{ $p('what_title') }}</h2>
                <dl class="space-y-4">
                    @foreach ($collected as $item)
                        <div>
                            <dt class="font-semibold text-primary-800">{{ $item['title'] }}</dt>
                            <dd>{{ $item['text'] }}</dd>
                        </div>
                    @endforeach
                </dl>
                <p class="mt-4">
                    {{ $p('what_cookies') }}
                    <a href="{{ r('cookies') }}" class="font-medium text-primary-800 underline decoration-accent-400/60 underline-offset-4 hover:text-accent-500">{{ __('legal.cookies.title') }}</a>.
                </p>
            </section>

            {{-- 3. Why and on what legal basis --}}
            <section id="privacy-why" class="scroll-mt-28">
                <h2 class="font-heading text-2xl md:text-3xl text-primary-800 mb-4">{{ $p('why_title') }}</h2>
                <ul class="list-disc ps-6 space-y-2 marker:text-oud-500">
                    <li>{{ $p('why_contract') }}</li>
                    <li>{{ $p('why_legal') }}</li>
                    <li>{{ $p('why_interest') }}</li>
                    <li>{{ $p('why_cart_reminders') }}</li>
                </ul>
                <p class="mt-4">{{ $p('why_not') }}</p>
            </section>

            {{-- 4. Who receives data --}}
            <section id="privacy-share" class="scroll-mt-28">
                <h2 class="font-heading text-2xl md:text-3xl text-primary-800 mb-4">{{ $p('share_title') }}</h2>
                <p class="mb-4">{{ $p('share_intro') }}</p>
                <dl class="space-y-4">
                    @foreach ($recipients as $item)
                        <div>
                            <dt class="font-semibold text-primary-800">{{ $item['title'] }}</dt>
                            <dd>{{ $item['text'] }}</dd>
                        </div>
                    @endforeach
                </dl>
                <p class="mt-4">{{ $p('transfer') }}</p>
            </section>

            {{-- 5. How long --}}
            <section id="privacy-keep" class="scroll-mt-28">
                <h2 class="font-heading text-2xl md:text-3xl text-primary-800 mb-4">{{ $p('keep_title') }}</h2>
                <ul class="list-disc ps-6 space-y-2 marker:text-oud-500">
                    <li>{{ $p('keep_orders') }}</li>
                    <li>{{ $p('keep_account') }}</li>
                    <li>{{ $p('keep_contact') }}</li>
                    <li>{{ $p('keep_stock') }}</li>
                    <li>{{ $p('keep_newsletter') }}</li>
                    <li>{{ $p('keep_stats') }}</li>
                    <li>{{ $p('keep_logs') }}</li>
                </ul>
            </section>

            {{-- 6. Security --}}
            <section id="privacy-security" class="scroll-mt-28">
                <h2 class="font-heading text-2xl md:text-3xl text-primary-800 mb-4">{{ $p('security_title') }}</h2>
                <p>{{ $p('security') }}</p>
            </section>

            {{-- 7. Your rights --}}
            <section id="privacy-rights" class="scroll-mt-28">
                <h2 class="font-heading text-2xl md:text-3xl text-primary-800 mb-4">{{ $p('rights_title') }}</h2>
                <p>{{ $p('rights') }}</p>
                <p class="mt-3">{{ $p('rights_how') }}</p>
                <p class="mt-3">{{ $p('rights_account') }}</p>
                <p class="mt-3">{{ $p('children') }}</p>
                <p class="mt-3">
                    {{ $p('complaint') }}
                    <a href="https://www.autoriteitpersoonsgegevens.nl" target="_blank" rel="noopener noreferrer" class="font-medium text-primary-800 underline decoration-accent-400/60 underline-offset-4 hover:text-accent-500" dir="ltr">autoriteitpersoonsgegevens.nl</a>.
                </p>
            </section>

            {{-- 8. Changes --}}
            <section id="privacy-changes" class="scroll-mt-28">
                <h2 class="font-heading text-2xl md:text-3xl text-primary-800 mb-4">{{ $p('changes_title') }}</h2>
                <p>{{ $p('changes') }}</p>
            </section>
        </article>
      </div>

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
