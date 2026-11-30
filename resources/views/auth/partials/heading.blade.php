{{-- Shared heading for the account pages: logo, eyebrow, title, subtitle. --}}
<div class="mb-8 text-start">
    <a href="{{ r('home') }}" class="inline-flex rounded-xl focus:outline-none focus-visible:ring-2 focus-visible:ring-accent-400/60 focus-visible:ring-offset-4">
        <x-application-logo class="h-10 w-auto" />
    </a>
    @isset($eyebrow)
        <p class="eyebrow mt-8">{{ $eyebrow }}</p>
    @endisset
    <h1 class="mt-3 font-heading text-3xl leading-tight text-primary-800 sm:text-4xl">{{ $title }}</h1>
    @isset($subtitle)
        <p class="mt-3 text-base leading-relaxed text-primary-800/65">{{ $subtitle }}</p>
    @endisset
</div>
