<x-app-layout :title="__('orders.lookup.title')" :noindex="true">
    <section class="relative overflow-hidden">
        <div class="pattern-star absolute inset-0 opacity-50 [mask-image:radial-gradient(ellipse_at_top,#000,transparent_70%)]" aria-hidden="true"></div>

        <div class="container-x relative section-tight">
            <div class="mx-auto max-w-lg">
                <div class="text-center" data-reveal="up">
                    <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-white text-oud-600 shadow-soft">
                        <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 8l8-4 8 4v8l-8 4-8-4zM4 8l8 4 8-4M12 12v8" /></svg>
                    </div>
                    <p class="eyebrow mt-6 justify-center">{{ __('orders.lookup_page.eyebrow') }}</p>
                    <h1 class="display-md mt-3">{{ __('orders.lookup.title') }}</h1>
                    <p class="mt-3 text-primary-800/65">{{ __('orders.lookup.subtitle') }}</p>
                </div>

                <form method="POST" action="{{ r('orders.lookup.submit') }}" class="card mt-10 space-y-5 p-6 sm:p-8" data-reveal="up" data-reveal-delay="100"
                      x-data="{ sending: false }" @submit="sending = true">
                    @csrf
                    <div>
                        <label for="lookup-number" class="field-label">{{ __('orders.lookup.number') }}</label>
                        <input id="lookup-number" name="number" value="{{ old('number') }}" required maxlength="20" inputmode="numeric" dir="ltr"
                               placeholder="{{ __('orders.lookup.number_placeholder') }}" autocomplete="off"
                               @error('number') aria-invalid="true" aria-describedby="lookup-number-error" @enderror
                               class="field text-start {{ $errors->has('number') ? 'border-red-300' : '' }}">
                        @error('number')<p id="lookup-number-error" class="mt-1.5 text-xs text-red-700">{{ $message }}</p>@enderror
                        <p class="mt-1.5 text-xs text-primary-800/50">{{ __('orders.lookup_page.hint') }}</p>
                    </div>
                    <div>
                        <label for="lookup-email" class="field-label">{{ __('orders.lookup.email') }}</label>
                        <input id="lookup-email" type="email" name="email" value="{{ old('email') }}" required maxlength="255" autocomplete="email" dir="ltr"
                               @error('email') aria-invalid="true" aria-describedby="lookup-email-error" @enderror
                               class="field {{ $errors->has('email') ? 'border-red-300' : '' }}">
                        @error('email')<p id="lookup-email-error" class="mt-1.5 text-xs text-red-700">{{ $message }}</p>@enderror
                    </div>
                    <button type="submit" class="btn-primary btn-lg w-full" :disabled="sending">{{ __('orders.lookup.submit') }}</button>
                </form>

                @guest
                    <p class="mt-6 text-center text-sm text-primary-800/60">
                        <a href="{{ r('login') }}" class="font-semibold text-primary-800 underline-offset-4 hover:text-accent-500 hover:underline">{{ __('orders.lookup_page.account') }}</a>
                    </p>
                @endguest
            </div>
        </div>
    </section>
</x-app-layout>
