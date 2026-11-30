@props([
    'href' => null,
    'active' => false,
    'disabled' => false,
    'badge' => null,
])

@php
    $base = 'group relative flex items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium transition duration-200';
    $state = $disabled
        ? 'cursor-not-allowed text-white/30'
        : ($active ? 'bg-white/10 text-white' : 'text-white/60 hover:bg-white/5 hover:text-white');
@endphp

@if ($disabled)
    <div class="{{ $base }} {{ $state }}">
        <span class="shrink-0">{{ $icon ?? '' }}</span>
        <span class="min-w-0 flex-1 truncate">{{ $slot }}</span>
    </div>
@else
    <a href="{{ $href }}" class="{{ $base }} {{ $state }}" @if ($active) aria-current="page" @endif>
        @if ($active)
            <span class="absolute inset-y-2 start-0 w-0.5 rounded-full bg-oud-400" aria-hidden="true"></span>
        @endif
        <span class="shrink-0 {{ $active ? 'text-oud-300' : 'text-white/40 group-hover:text-white/80' }}">{{ $icon ?? '' }}</span>
        <span class="min-w-0 flex-1 truncate">{{ $slot }}</span>
        @if (!empty($badge))
            <span class="inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-accent-400 px-1.5 text-[11px] font-bold text-white">{{ $badge }}</span>
        @endif
    </a>
@endif
