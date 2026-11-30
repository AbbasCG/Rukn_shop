<x-app-layout :title="__('newsletter.unsubscribe_title')" :noindex="true">
    <section class="relative overflow-hidden">
        <div class="pattern-star absolute inset-0 opacity-50 [mask-image:radial-gradient(ellipse_at_top,#000,transparent_70%)]" aria-hidden="true"></div>

        <div class="container-x relative section-tight">
            <div class="card mx-auto max-w-lg px-6 py-12 text-center sm:px-12" data-reveal="up">
                <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-sand-100 text-oud-600">
                    @if ($done)
                        <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
                    @else
                        <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16v12H4zM4 7l8 6 8-6" /></svg>
                    @endif
                </div>
                <h1 class="mt-6 font-heading text-2xl text-primary-800 sm:text-3xl">{{ __('newsletter.unsubscribe_title') }}</h1>
                @if ($done)
                    <p class="mt-4 leading-relaxed text-primary-800/70" role="status">{{ __('newsletter.unsubscribed') }}</p>
                @else
                    <p class="mt-4 leading-relaxed text-primary-800/70">{{ __('newsletter.unsubscribe_question') }}</p>
                    <form method="POST" action="{{ $action }}" class="mt-8">
                        <button type="submit" class="btn-primary">{{ __('newsletter.unsubscribe_button') }}</button>
                    </form>
                @endif
                <a href="{{ r('home') }}" class="mt-8 inline-flex items-center gap-2 text-sm font-semibold text-primary-800/70 transition hover:text-primary-800">
                    <svg class="h-4 w-4 rtl:rotate-180" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" /></svg>
                    {{ __('newsletter.to_shop') }}
                </a>
            </div>
        </div>
    </section>
</x-app-layout>
