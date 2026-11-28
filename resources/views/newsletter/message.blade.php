<x-app-layout :title="$title" :noindex="true">
    <div class="max-w-lg mx-auto px-4 py-20 text-center">
        <h1 class="text-2xl font-bold text-primary-dark">{{ $title }}</h1>
        <p class="mt-4 text-neutral-700">{{ $text }}</p>
        <a href="{{ r('products.index') }}" class="btn-primary mt-8">{{ __('newsletter.to_shop') }}</a>
    </div>
</x-app-layout>
