@props(["level" => 2, "class" => ""])
@php
    $tag = 'h' . $level;
    $sizeClass = $level === 1 ? 'display-md' : 'font-heading text-2xl md:text-3xl leading-tight';
@endphp
<{{ $tag }} {{ $attributes->merge(["class" => "{$sizeClass} tracking-tight text-primary-800 text-start {$class}"]) }}>
    {{ $slot }}
</{{ $tag }}>
