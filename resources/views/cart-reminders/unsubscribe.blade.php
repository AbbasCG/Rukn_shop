<x-app-layout :title="__('cart_reminders.title')" :noindex="true">
    <section class="relative overflow-hidden">
        <div class="pattern-star absolute inset-0 opacity-50 [mask-image:radial-gradient(ellipse_at_top,#000,transparent_70%)]" aria-hidden="true"></div>

        <div class="container-x relative section-tight">
            <div class="card mx-auto max-w-lg px-6 py-12 text-center sm:px-12" data-reveal="up">
                <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-sand-100 text-oud-600">
                    @if ($done)
                        <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
                    @else
                        <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2c0 .5-.2 1-.6 1.4L4 17h5m6 0a3 3 0 11-6 0" /></svg>
                    @endif
                </div>
                <p class="eyebrow mt-6 justify-center">{{ __('cart_reminders.eyebrow') }}</p>
                <h1 class="mt-3 font-heading text-2xl text-primary-800 sm:text-3xl">{{ __('cart_reminders.title') }}</h1>
                @if ($done)
                    <p class="mt-4 leading-relaxed text-primary-800/70" role="status">{{ __('cart_reminders.done') }}</p>
                    <p class="mt-2 text-sm text-primary-800/50">{{ __('cart_reminders.turn_on_again') }}</p>
                @else
                    <p class="mt-4 leading-relaxed text-primary-800/70">{{ __('cart_reminders.question') }}</p>
                    <form method="POST" action="{{ $action }}" class="mt-8">
                        <button type="submit" class="btn-primary">{{ __('cart_reminders.button') }}</button>
                    </form>
                @endif
                <a href="{{ r('home') }}" class="mt-8 inline-flex items-center gap-2 text-sm font-semibold text-primary-800/70 transition hover:text-primary-800">
                    <svg class="h-4 w-4 rtl:rotate-180" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" /></svg>
                    {{ __('cart_reminders.back') }}
                </a>
            </div>
        </div>
    </section>
</x-app-layout>
