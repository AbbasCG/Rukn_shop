{{-- Excel import stepper. Expects $current (1–5). --}}
@php
    $steps = ['download', 'edit', 'upload', 'preview', 'apply'];
@endphp
<ol class="admin-card flex items-center gap-1 overflow-x-auto p-2 sm:gap-2 sm:p-3">
    @foreach ($steps as $i => $step)
        @php $n = $i + 1; $done = $n < $current; $active = $n === $current; @endphp
        <li class="flex shrink-0 items-center gap-1 sm:gap-2" @if ($active) aria-current="step" @endif>
            <span class="flex items-center gap-2 rounded-xl px-2 py-1.5 sm:px-3 {{ $active ? 'bg-sand-100' : '' }}">
                <span class="flex h-6 w-6 items-center justify-center rounded-full text-xs font-semibold
                    {{ $done ? 'bg-emerald-500 text-white' : ($active ? 'bg-accent-400 text-white' : 'bg-primary-800/[0.06] text-primary-800/50') }}">
                    @if ($done)
                        @include('admin.partials.icon', ['name' => 'check', 'class' => 'h-3.5 w-3.5'])
                    @else
                        {{ $n }}
                    @endif
                </span>
                <span class="text-sm {{ $active ? 'font-semibold text-primary-800' : ($done ? 'text-primary-800/70' : 'text-primary-800/45') }} {{ $active ? '' : 'hidden md:inline' }}">{{ __('admin_catalog.excel.steps.' . $step) }}</span>
            </span>
            @unless ($loop->last)
                <span class="h-px w-4 bg-primary-800/15 sm:w-8" aria-hidden="true"></span>
            @endunless
        </li>
    @endforeach
</ol>
