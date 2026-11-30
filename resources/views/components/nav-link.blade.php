@props(['active' => false])

@php
    $classes = ($active ?? false)
        ? 'relative inline-flex items-center whitespace-nowrap rounded-full bg-primary-800 px-4 py-2 text-sm font-medium text-white shadow-sm transition duration-300'
        : 'relative inline-flex items-center whitespace-nowrap rounded-full px-4 py-2 text-sm font-medium text-primary-800/70 transition duration-300 hover:bg-white hover:text-primary-800 hover:shadow-sm';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }} @if($active) aria-current="page" @endif>{{ $slot }}</a>
