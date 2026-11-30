{{--
    Sizes & colours editor (product create/edit).
    Submits: size_system, sizes[], colors[i][key|hex|names][nl|en|ar],
             variants[i][size|color_key|stock|price|sale_price]
    Expects optional $product.
--}}
@php
    $product = $product ?? null;
    $old = fn ($key, $default) => old($key) !== null ? old($key) : $default;

    $initial = [
        'sizeSystem' => $old('size_system', $product?->size_system ?? ''),
        'sizes' => array_values($old('sizes', $product?->sizes ?? [])),
        'colors' => array_values($old('colors', $product?->colors ?? [])),
        'variants' => array_values($old('variants', $product
            ? $product->variants->map(fn ($v) => [
                'size' => $v->size, 'color_key' => $v->color_key,
                'stock' => $v->stock, 'price' => $v->price, 'sale_price' => $v->sale_price,
            ])->all()
            : [])),
    ];
    $lists = ['lengths' => \App\Models\Product::SIZE_LENGTHS, 'letters' => \App\Models\Product::SIZE_LETTERS];
    $systems = [
        '' => ['admin.variants.size_none', 'admin.variants.size_none_desc'],
        'lengths' => ['admin.variants.size_lengths', 'admin.variants.size_lengths_desc'],
        'letters' => ['admin.variants.size_letters', 'admin.variants.size_letters_desc'],
        'custom' => ['admin.variants.size_custom', 'admin.variants.size_custom_desc'],
    ];
    $languages = ['nl' => 'Nederlands', 'en' => 'English', 'ar' => 'العربية'];
@endphp

<fieldset
    class="admin-card min-w-0"
    x-data="productVariants(@js($initial), @js($lists))"
    x-init="saleType = @js(old('sale_type', $product?->sale_type ?? ''))"
    @sale-type.window="saleType = $event.detail"
>
    <legend class="float-start w-full border-b border-primary-800/[0.06] px-5 py-4">
        <span class="admin-card-title block">{{ __('admin.variants.title') }}</span>
        <span class="admin-help mt-0.5 block">{{ __('admin.variants.help') }}</span>
    </legend>

    <div class="admin-card-body clear-both space-y-7">
        {{-- 1. Size system --}}
        <div class="space-y-2.5">
            <p class="admin-label mb-0">{{ __('admin.variants.size_system') }}</p>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                @foreach ($systems as $value => [$label, $desc])
                    <label class="flex cursor-pointer items-start gap-3 rounded-xl border p-3 transition"
                           :class="sizeSystem === @js($value) ? 'border-accent-400 bg-accent-50/50 ring-1 ring-accent-400' : 'border-primary-800/10 hover:border-primary-800/25'">
                        <input type="radio" name="size_system" value="{{ $value }}" x-model="sizeSystem" class="mt-0.5 border-primary-800/30 text-accent-500 focus:ring-accent-400">
                        <span>
                            <span class="block text-sm font-medium text-primary-800">{{ __($label) }}</span>
                            <span class="mt-0.5 block text-xs text-primary-800/55">{{ __($desc) }}</span>
                        </span>
                    </label>
                @endforeach
            </div>
            @error('size_system')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
        </div>

        {{-- 2. Sizes --}}
        <div class="space-y-2.5" x-show="sizeSystem !== ''" x-cloak>
            <p class="admin-label mb-0">{{ __('admin.variants.sizes') }}</p>
            <template x-if="sizeSystem === 'lengths' || sizeSystem === 'letters'">
                <div class="flex flex-wrap gap-2">
                    <template x-for="size in lists[sizeSystem]" :key="size">
                        <label class="inline-flex cursor-pointer items-center rounded-full border px-3.5 py-1.5 text-sm font-medium transition has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-accent-400"
                               :class="sizes.includes(size) ? 'border-primary-800 bg-primary-800 text-white' : 'border-primary-800/15 text-primary-800 hover:border-primary-800/40'">
                            <input type="checkbox" :value="size" x-model="sizes" class="sr-only">
                            <span x-text="size" dir="ltr"></span>
                        </label>
                    </template>
                </div>
            </template>
            <template x-if="sizeSystem === 'custom'">
                <input type="text" x-model="customSizes" placeholder="{{ __('admin.variants.custom_sizes_placeholder') }}" class="admin-input">
            </template>
            <template x-for="size in activeSizes" :key="'s-' + size">
                <input type="hidden" name="sizes[]" :value="size">
            </template>
            @error('sizes')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
            @error('sizes.*')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
        </div>

        {{-- 3. Colours --}}
        <div class="space-y-2.5">
            <p class="admin-label mb-0">{{ __('admin.variants.colors') }}</p>
            <template x-for="(color, index) in colors" :key="color.key">
                <div class="flex flex-wrap items-end gap-3 rounded-xl border border-primary-800/10 bg-sand-50/60 p-3">
                    <input type="hidden" :name="`colors[${index}][key]`" :value="color.key">
                    <label class="text-xs font-medium text-primary-800/60">
                        {{ __('admin.variants.color_swatch') }}
                        <input type="color" :name="`colors[${index}][hex]`" x-model="color.hex" class="mt-1 block h-10 w-14 cursor-pointer rounded-lg border border-primary-800/10 bg-white p-1">
                    </label>
                    @foreach ($languages as $code => $language)
                        <label class="min-w-32 flex-1 text-xs font-medium text-primary-800/60">
                            {{ $language }}
                            <input type="text" :name="`colors[${index}][names][{{ $code }}]`" x-model="color.names.{{ $code }}"
                                   lang="{{ $code }}" dir="{{ $code === 'ar' ? 'rtl' : 'ltr' }}" maxlength="50"
                                   class="admin-input mt-1 py-2">
                        </label>
                    @endforeach
                    <button type="button" @click="removeColor(index)" class="icon-btn-danger" title="{{ __('admin.variants.remove') }}" aria-label="{{ __('admin.variants.remove') }}">
                        @include('admin.partials.icon', ['name' => 'trash', 'class' => 'h-4 w-4'])
                    </button>
                </div>
            </template>
            <button type="button" @click="addColor()" class="btn-ghost btn-sm h-9 border border-dashed border-primary-800/20 px-4">
                @include('admin.partials.icon', ['name' => 'plus', 'class' => 'h-4 w-4'])
                {{ __('admin.variants.add_color') }}
            </button>
            @error('colors')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
            @error('colors.*')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
        </div>

        {{-- 4. Stock & price per variant --}}
        <div class="space-y-2.5">
            <p class="admin-label mb-0">{{ __('admin.variants.table') }}</p>
            <p class="rounded-xl bg-sand-50 px-4 py-3 text-xs text-primary-800/60" x-show="combos.length === 0">{{ __('admin.variants.empty') }}</p>
            <div x-show="combos.length > 0" x-cloak class="space-y-2">
                <div class="admin-table-wrap rounded-xl border border-primary-800/[0.08]">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th x-show="activeSizes.length">{{ __('admin.variants.size') }}</th>
                                <th x-show="colors.length">{{ __('admin.variants.color') }}</th>
                                <th>{{ __('admin.variants.stock') }}</th>
                                <th>{{ __('admin.variants.price') }}</th>
                                <th x-show="saleType === 'price'">{{ __('admin.sale.variant_sale_price') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-for="(combo, index) in combos" :key="combo.id">
                                <tr>
                                    <td class="font-medium" x-show="activeSizes.length"><span dir="ltr" x-text="combo.size"></span></td>
                                    <td x-show="colors.length">
                                        <span class="inline-flex items-center gap-2" x-show="combo.color">
                                            <span class="h-4 w-4 rounded-full border border-primary-800/15" :style="`background:${combo.color?.hex || '#ffffff'}`"></span>
                                            <span x-text="colorLabel(combo.color)"></span>
                                        </span>
                                    </td>
                                    <td>
                                        <input type="hidden" :name="`variants[${index}][size]`" :value="combo.size ?? ''">
                                        <input type="hidden" :name="`variants[${index}][color_key]`" :value="combo.color?.key ?? ''">
                                        <input type="number" min="0" step="1" required :name="`variants[${index}][stock]`"
                                               x-model="values[combo.id].stock" class="admin-input w-24 py-1.5">
                                    </td>
                                    <td>
                                        <input type="number" min="0" step="0.01" :name="`variants[${index}][price]`"
                                               x-model="values[combo.id].price" class="admin-input w-28 py-1.5">
                                    </td>
                                    {{-- Reduced price of a size/colour with its own price (only for "new price" reductions). --}}
                                    <td x-show="saleType === 'price'">
                                        <input type="number" min="0" step="0.01" :name="`variants[${index}][sale_price]`"
                                               x-model="values[combo.id].sale_price" :disabled="values[combo.id].price === '' || values[combo.id].price === null"
                                               class="admin-input w-28 py-1.5 disabled:bg-sand-100 disabled:text-primary-800/40">
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
                <p class="admin-help">{{ __('admin.variants.price_hint') }}</p>
                <p class="admin-help mt-0" x-show="saleType === 'price'">{{ __('admin.sale.variant_sale_price_hint') }}</p>
                <p class="admin-help mt-0">{{ __('admin.variants.stock_note') }}</p>
            </div>
            @error('variants')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
            @error('variants.*')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
    </div>
</fieldset>
