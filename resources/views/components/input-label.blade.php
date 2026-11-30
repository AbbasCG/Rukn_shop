@props(['value' => null, 'required' => false])

<label {{ $attributes->merge(['class' => 'field-label']) }}>
    {{ $value ?? $slot }}@if ($required)<span class="ms-0.5 text-accent-500" aria-hidden="true">*</span>@endif
</label>
