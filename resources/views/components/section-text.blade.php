@props(["class" => ""])
<p {{ $attributes->merge(["class" => "text-base leading-relaxed text-primary-800/70 text-start {$class}"]) }}>
    {{ $slot }}
</p>
