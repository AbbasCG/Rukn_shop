<x-app-layout :title="$title" :noindex="true">
    <section class="relative overflow-hidden">
        <div class="pattern-star absolute inset-0 opacity-50 [mask-image:radial-gradient(ellipse_at_top,#000,transparent_70%)]" aria-hidden="true"></div>

        <div class="container-x relative section-tight">
            <div class="card mx-auto max-w-lg px-6 py-12 text-center sm:px-12" data-reveal="up">
                <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-sand-100 text-oud-600">
                    <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16v12H4zM4 7l8 6 8-6" /></svg>
                </div>
                <p class="eyebrow mt-6 justify-center">{{ __('newsletter.unsubscribe_title') }}</p>
                <h1 class="mt-3 font-heading text-2xl text-primary-800 sm:text-3xl">{{ $title }}</h1>
                <p class="mt-4 leading-relaxed text-primary-800/70">{{ $text }}</p>
                <div class="mt-8 flex flex-col items-center justify-center gap-3 sm:flex-row">
                    <a href="{{ r('products.index') }}" class="btn-accent">{{ __('newsletter.to_shop') }}</a>
                    <a href="{{ r('collections') }}" class="btn-ghost">{{ __('newsletter.browse_collections') }}</a>
                </div>
            </div>
        </div>
    </section>
</x-app-layout>
