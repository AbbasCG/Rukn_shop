{{--
    Price reduction (product create/edit).
    Submits: sale_type (''|percent|price), sale_value, sale_start, sale_end (Y-m-d, optional).
    Expects optional $product.
--}}
@php
    $product = $product ?? null;
    $type = old('sale_type', $product?->sale_type ?? '');
    $start = old('sale_start', $product?->saleFirstDay()?->toDateString());
    $end = old('sale_end', $product?->saleLastDay()?->toDateString());
    $warnings = $product ? $product->saleReferenceWarnings() : [];
@endphp

<fieldset class="admin-card min-w-0" x-data="{ type: @js($type) }" x-init="$watch('type', t => $dispatch('sale-type', t))">
    <legend class="float-start flex w-full flex-wrap items-start justify-between gap-3 border-b border-primary-800/[0.06] px-5 py-4">
        <span>
            <span class="admin-card-title block">{{ __('admin.sale.title') }}</span>
            <span class="admin-help mt-0.5 block">{{ __('admin.sale.help') }}</span>
        </span>
        @if ($product?->saleIsRunning())
            <span class="pill pill-accent">{{ __('admin.sale.status_running') }}</span>
        @elseif ($product?->saleIsScheduled())
            <span class="pill pill-warning">{{ __('admin.sale.status_scheduled', ['date' => $product->saleFirstDay()->translatedFormat('j F Y')]) }}</span>
        @elseif ($product && $product->sale_type && $product->sale_ends_at?->isPast())
            <span class="pill pill-neutral">{{ __('admin.sale.status_ended') }}</span>
        @endif
    </legend>

    <div class="admin-card-body clear-both space-y-5">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
            @foreach (['' => 'none', 'percent' => 'percent', 'price' => 'price'] as $value => $label)
                <label class="flex cursor-pointer items-start gap-3 rounded-xl border p-3 transition"
                       :class="type === @js($value) ? 'border-accent-400 bg-accent-50/50 ring-1 ring-accent-400' : 'border-primary-800/10 hover:border-primary-800/25'">
                    <input type="radio" name="sale_type" value="{{ $value }}" x-model="type" class="mt-0.5 border-primary-800/30 text-accent-500 focus:ring-accent-400">
                    <span>
                        <span class="block text-sm font-medium text-primary-800">{{ __('admin.sale.type_' . $label) }}</span>
                        <span class="mt-0.5 block text-xs text-primary-800/55">{{ __('admin.sale.type_' . $label . '_desc') }}</span>
                    </span>
                </label>
            @endforeach
        </div>
        @error('sale_type')<p class="text-sm text-red-600">{{ $message }}</p>@enderror

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3" x-show="type !== ''" x-cloak>
            <div>
                <label for="sale_value" class="admin-label">
                    <span x-show="type === 'percent'">{{ __('admin.sale.value_percent') }}</span>
                    <span x-show="type === 'price'">{{ __('admin.sale.value_price') }}</span>
                </label>
                <input id="sale_value" type="number" name="sale_value" step="0.01" min="0.01"
                       :max="type === 'percent' ? 99 : null" :required="type !== ''"
                       value="{{ old('sale_value', $product?->sale_value) }}"
                       class="admin-input">
                @error('sale_value')<p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="sale_start" class="admin-label">{{ __('admin.sale.start') }}</label>
                <input id="sale_start" type="date" name="sale_start" value="{{ $start }}" class="admin-input">
                @error('sale_start')<p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="sale_end" class="admin-label">{{ __('admin.sale.end') }}</label>
                <input id="sale_end" type="date" name="sale_end" value="{{ $end }}" class="admin-input">
                @error('sale_end')<p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
            <p class="admin-help mt-0 sm:col-span-3">{{ __('admin.sale.dates_hint') }}</p>
        </div>

        {{-- Dutch/EU price rules: the crossed-out price must be the lowest of the 30 days before. --}}
        <div class="flex gap-3 rounded-xl bg-sand-50 px-4 py-3 text-xs leading-relaxed text-primary-800/75" x-show="type !== ''" x-cloak>
            <span class="mt-0.5 shrink-0 text-oud-500">@include('admin.partials.icon', ['name' => 'currency', 'class' => 'h-4 w-4'])</span>
            <span>{{ __('admin.sale.rule') }}</span>
        </div>
        @foreach ($warnings as $warning)
            <p class="flex gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800" x-show="type !== ''">
                <span class="mt-0.5 shrink-0">@include('admin.partials.icon', ['name' => 'exclamation-triangle', 'class' => 'h-4 w-4'])</span>
                <span>{{ __('admin.sale.warning_' . $warning['key'], ['date' => $warning['date']->copy()->tz(\App\Models\Product::SALE_TIMEZONE)->translatedFormat('j F Y')]) }}</span>
            </p>
        @endforeach
    </div>
</fieldset>
