{{-- Customers waiting for an email when this product (or a size/colour) is back. --}}
@php
    $waiting = $product->stockNotifications()->whereNull('notified_at')->with('variant')->get()
        ->groupBy(fn ($n) => $n->variant_id ?? 0)
        ->map(fn ($group) => [
            'label' => $group->first()->variant?->setRelation('product', $product)->label() ?: null,
            'count' => $group->count(),
        ])
        ->sortByDesc('count')->values();
@endphp
@if ($waiting->isNotEmpty())
    <div class="rounded-xl border border-oud-300/40 bg-oud-300/10 p-4 text-sm text-primary-800">
        <p class="flex items-center gap-2 font-semibold">
            <span class="text-oud-600">@include('admin.partials.icon', ['name' => 'bell', 'class' => 'h-4 w-4'])</span>
            {{ trans_choice('admin.stock_alerts.waiting', $waiting->sum('count'), ['count' => $waiting->sum('count')]) }}
        </p>
        <p class="mt-1 text-xs leading-relaxed text-primary-800/65">{{ __('admin.stock_alerts.explain') }}</p>
        @if ($waiting->contains(fn ($w) => $w['label']))
            <ul class="mt-3 flex flex-wrap gap-1.5">
                @foreach ($waiting as $w)
                    <li class="rounded-lg border border-primary-800/[0.08] bg-white px-2.5 py-1 text-xs"><bdi>{{ $w['label'] ?? '—' }}</bdi>: <span class="font-semibold">{{ $w['count'] }}</span></li>
                @endforeach
            </ul>
        @endif
    </div>
@endif
