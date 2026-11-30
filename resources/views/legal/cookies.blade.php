@php
    // Update this date whenever the cookies the shop uses change.
    $updated = \Carbon\Carbon::parse('2026-11-28')->locale(app()->getLocale())->isoFormat('D MMMM YYYY');
    $cookies = [
        ['name' => config('session.cookie'), 'purpose' => __('legal.cookies.session_purpose'),
         'duration' => __('legal.cookies.session_duration', ['minutes' => config('session.lifetime')])],
        ['name' => 'XSRF-TOKEN', 'purpose' => __('legal.cookies.xsrf_purpose'), 'duration' => __('legal.cookies.xsrf_duration')],
        ['name' => 'remember_web_…', 'purpose' => __('legal.cookies.remember_purpose'), 'duration' => __('legal.cookies.remember_duration')],
        ['name' => 'wishlist', 'purpose' => __('legal.cookies.wishlist_purpose'), 'duration' => __('legal.cookies.wishlist_duration')],
    ];
    $sections = [
        'cookies-table' => __('legal.cookies.table_title'),
        'cookies-storage' => __('legal.cookies.storage_title'),
        'cookies-third' => __('legal.cookies.third_title'),
        'cookies-manage' => __('legal.cookies.manage_title'),
    ];
    $h2 = 'font-heading text-2xl md:text-3xl text-primary-800 mb-4';
@endphp
<x-app-layout :title="__('legal.cookies.title')" :description="__('legal.cookies.intro')">
    @include('legal.partials.hero', ['title' => __('legal.cookies.title'), 'meta' => __('legal.cookies.updated', ['date' => $updated])])

    <div class="container-x py-12 md:py-16">
        <div class="grid gap-10 lg:grid-cols-12 lg:gap-14">
            @include('legal.partials.toc', ['sections' => $sections])

            <article class="min-w-0 card space-y-12 p-6 text-start leading-[1.85] text-primary-800/80 sm:p-10 md:p-12 lg:col-span-8 xl:col-span-9">
            <p class="text-lg text-primary-800/85">{{ __('legal.cookies.intro') }}</p>

            <section id="cookies-table" class="scroll-mt-28">
                <h2 class="{{ $h2 }}">{{ __('legal.cookies.table_title') }}</h2>
                <div class="overflow-x-auto rounded-2xl border border-primary-800/10">
                    <table class="min-w-full text-sm">
                        <thead>
                            <tr class="bg-sand-100 text-primary-800/70">
                                <th class="px-4 py-3 text-start font-semibold">{{ __('legal.cookies.name') }}</th>
                                <th class="px-4 py-3 text-start font-semibold">{{ __('legal.cookies.purpose') }}</th>
                                <th class="px-4 py-3 text-start font-semibold">{{ __('legal.cookies.duration') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($cookies as $cookie)
                                <tr class="border-t border-primary-800/10 align-top">
                                    <td class="px-4 py-3 font-mono text-xs text-primary-800" dir="ltr">{{ $cookie['name'] }}</td>
                                    <td class="px-4 py-3 text-primary-800/80">{{ $cookie['purpose'] }}</td>
                                    <td class="px-4 py-3 text-primary-800/80">{{ $cookie['duration'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>

            <section id="cookies-storage" class="scroll-mt-28">
                <h2 class="{{ $h2 }}">{{ __('legal.cookies.storage_title') }}</h2>
                <p>{{ __('legal.cookies.storage_text') }}</p>
            </section>

            <section id="cookies-third" class="scroll-mt-28">
                <h2 class="{{ $h2 }}">{{ __('legal.cookies.third_title') }}</h2>
                <ul class="list-disc ps-5 space-y-2 marker:text-oud-500">
                    <li>{{ __('legal.cookies.third_fonts') }}</li>
                    @if (\App\Support\Payments::onlineEnabled())
                        <li>{{ __('legal.cookies.third_mollie') }}</li>
                    @endif
                    <li>{{ __('legal.cookies.third_links') }}</li>
                </ul>
            </section>

            <section id="cookies-manage" class="scroll-mt-28">
                <h2 class="{{ $h2 }}">{{ __('legal.cookies.manage_title') }}</h2>
                <p>{{ __('legal.cookies.manage_text') }}</p>
            </section>

            <p class="rounded-2xl border border-oud-300/40 bg-sand-50 p-5 text-sm text-primary-800/75">{{ __('legal.cookies.contact', ['email' => config('shop.contact_email')]) }}</p>
            </article>
        </div>
    </div>
</x-app-layout>
