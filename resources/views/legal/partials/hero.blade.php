{{--
    Header of a legal page. Expects: $title, $meta (date line), optional $intro.
--}}
<section class="relative isolate overflow-hidden bg-sand-100 print-hide">
    <div class="absolute inset-0 -z-10 pattern-star opacity-60" aria-hidden="true"></div>
    <div class="absolute -end-24 -top-24 -z-10 h-72 w-72 rounded-full bg-oud-300/25 blur-3xl" aria-hidden="true"></div>
    <div class="grain" aria-hidden="true"></div>
    <div class="container-x py-14 md:py-20">
        <div class="max-w-3xl space-y-4 text-start">
            <p class="eyebrow" data-reveal="up">{{ __('legal.page_eyebrow') }}</p>
            <h1 class="display-lg" data-split>{{ $title }}</h1>
            <p class="inline-flex items-center gap-2 text-sm text-primary-800/60" data-reveal="up" data-reveal-delay="150">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="5" width="16" height="15" rx="2"/><path stroke-linecap="round" d="M4 10h16M9 3v4m6-4v4"/></svg>
                {{ $meta }}
            </p>
            @if (filled($intro ?? null))
                <p class="lead max-w-2xl" data-reveal="up" data-reveal-delay="200">{{ $intro }}</p>
            @endif
        </div>
    </div>
</section>
