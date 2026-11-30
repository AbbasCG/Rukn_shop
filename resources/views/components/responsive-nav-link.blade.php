@props(['active'])

@php
$classes = ($active ?? false)
            ? 'flex w-full items-center gap-3 rounded-2xl border-s-2 border-accent-400 bg-white px-4 py-3 text-start text-base font-semibold text-primary-800 shadow-soft transition focus:outline-none focus-visible:ring-2 focus-visible:ring-accent-400/50'
            : 'flex w-full items-center gap-3 rounded-2xl border-s-2 border-transparent px-4 py-3 text-start text-base font-medium text-primary-800/70 transition hover:bg-white/70 hover:text-primary-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-accent-400/50';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }} @if ($active ?? false) aria-current="page" @endif>
    {{ $slot }}
</a>
