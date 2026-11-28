<x-app-layout :title="__('newsletter.unsubscribe_title')" :noindex="true">
    <div class="max-w-lg mx-auto px-4 py-20 text-center">
        <h1 class="text-2xl font-bold text-primary-dark">{{ __('newsletter.unsubscribe_title') }}</h1>
        @if ($done)
            <p class="mt-4 text-neutral-700">{{ __('newsletter.unsubscribed') }}</p>
        @else
            <p class="mt-4 text-neutral-700">{{ __('newsletter.unsubscribe_question') }}</p>
            <form method="POST" action="{{ $action }}" class="mt-6">
                <button type="submit" class="btn-primary">{{ __('newsletter.unsubscribe_button') }}</button>
            </form>
        @endif
        <a href="{{ r('home') }}" class="mt-8 inline-block text-sm text-primary-dark underline underline-offset-2">{{ __('newsletter.to_shop') }}</a>
    </div>
</x-app-layout>
