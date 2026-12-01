{{--
    Product form body (create + edit). Must be placed inside the <form>.
    Expects $categories and optional $product (edit).
--}}
@php
    $product = $product ?? null;
    $initialSpecifications = old('specifications', $product?->specifications ?? [['key' => '', 'value' => '']]);
    if (empty($initialSpecifications)) {
        $initialSpecifications = [['key' => '', 'value' => '']];
    }
    $shopBase = rtrim(route('products.show', ['locale' => app()->getLocale(), 'product' => '__SLUG__']), '/');
    $shopBase = \Illuminate\Support\Str::beforeLast($shopBase, '__SLUG__');
    $errorClass = 'mt-1.5 text-sm text-red-600';
@endphp

<div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem] lg:items-start xl:grid-cols-[minmax(0,1fr)_22rem]">
    {{-- ===== Main column ===== --}}
    <div class="min-w-0 space-y-6">

        {{-- Basic info --}}
        <section class="admin-card" aria-labelledby="card-basic">
            <div class="admin-card-header">
                <div>
                    <h2 id="card-basic" class="admin-card-title">{{ __('admin_catalog.form.basic') }}</h2>
                    <p class="admin-help mt-0.5">{{ __('admin_catalog.form.basic_help') }}</p>
                </div>
                @if (\App\Support\Ai\ProductWriter::enabled())
                    @include('admin.products.partials.ai-writer', ['product' => $product])
                @endif
            </div>
            <div class="admin-card-body space-y-5">
                <div>
                    <label for="name" class="admin-label">{{ __('admin.products.form.name') }}</label>
                    <input id="name" name="name" type="text" value="{{ old('name', $product?->name) }}" required
                           placeholder="{{ __('admin.products.form.placeholders.name') }}" class="admin-input text-base">
                    @error('name')<p class="{{ $errorClass }}">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="short_description" class="admin-label">{{ __('admin.products.form.short_description') }}</label>
                    <textarea id="short_description" name="short_description" rows="2"
                              placeholder="{{ __('admin.products.form.placeholders.short_description') }}"
                              class="admin-input">{{ old('short_description', $product?->short_description) }}</textarea>
                    @error('short_description')<p class="{{ $errorClass }}">{{ $message }}</p>@enderror
                </div>
            </div>
        </section>

        {{-- Description --}}
        <section class="admin-card" aria-labelledby="card-description">
            <div class="admin-card-header">
                <div>
                    <h2 id="card-description" class="admin-card-title">{{ __('admin_catalog.form.description') }}</h2>
                    <p class="admin-help mt-0.5">{{ __('admin_catalog.form.description_help') }}</p>
                </div>
            </div>
            <div class="admin-card-body">
                <label for="long_description" class="sr-only">{{ __('admin.products.form.long_description') }}</label>
                <textarea id="long_description" name="long_description" rows="7"
                          placeholder="{{ __('admin.products.form.placeholders.long_description') }}"
                          class="admin-input leading-relaxed">{{ old('long_description', $product?->long_description) }}</textarea>
                @error('long_description')<p class="{{ $errorClass }}">{{ $message }}</p>@enderror
            </div>
        </section>

        {{-- Images --}}
        <section class="admin-card" aria-labelledby="card-images">
            <div class="admin-card-header">
                <div>
                    <h2 id="card-images" class="admin-card-title">{{ __('admin_catalog.form.images') }}</h2>
                    <p class="admin-help mt-0.5">{{ __('admin_catalog.form.images_help') }}</p>
                </div>
                @if ($product && $product->images->count() > 0)
                    <span class="pill pill-neutral">{{ __('admin.products.images.existing_images') }} ({{ $product->images->count() }})</span>
                @endif
            </div>
            <div class="admin-card-body space-y-5">
                {{-- Existing photos (edit) --}}
                @if ($product && $product->images->count() > 0)
                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-4">
                        @foreach ($product->images as $image)
                            <div class="group relative aspect-square overflow-hidden rounded-xl border border-primary-800/[0.08] bg-sand-100" x-data="{ remove: false }">
                                <img src="{{ $product->imageUrlFromPath($image->path) }}"
                                     alt="{{ __('admin.products.images.product_image_alt') }}"
                                     class="h-full w-full object-cover transition" :class="remove ? 'opacity-30 grayscale' : ''"
                                     onerror="this.src='{{ asset(\App\Models\Product::FALLBACK_IMAGE) }}'">

                                {{-- Main photo (star) --}}
                                <label class="absolute start-2 top-2 cursor-pointer" title="{{ __('admin.products.images.set_as_primary') }}">
                                    <input type="radio" name="primary_image_id" value="{{ $image->id }}" {{ $image->is_primary ? 'checked' : '' }} class="peer sr-only">
                                    <span class="sr-only">{{ __('admin.products.images.set_as_primary') }}</span>
                                    <span class="flex h-8 w-8 items-center justify-center rounded-full bg-white/90 text-primary-800/50 shadow-sm backdrop-blur transition hover:text-oud-500 peer-checked:bg-oud-500 peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-accent-400">
                                        <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                                    </span>
                                </label>

                                {{-- Remove on save --}}
                                <input type="checkbox" id="delete-image-{{ $image->id }}" name="images_to_delete[]" value="{{ $image->id }}" x-model="remove" class="hidden">
                                <button type="button" @click="remove = !remove" x-show="!remove"
                                        class="absolute end-2 top-2 flex h-8 w-8 items-center justify-center rounded-full bg-white/90 text-red-600 opacity-100 shadow-sm backdrop-blur transition hover:bg-red-600 hover:text-white focus:opacity-100 sm:opacity-0 sm:group-hover:opacity-100"
                                        title="{{ __('admin_catalog.form.remove_photo') }}" aria-label="{{ __('admin_catalog.form.remove_photo') }}">
                                    @include('admin.partials.icon', ['name' => 'trash', 'class' => 'h-4 w-4'])
                                </button>
                                <div x-show="remove" x-cloak class="absolute inset-0 flex flex-col items-center justify-center gap-2 p-2 text-center">
                                    <span class="pill pill-danger bg-white">{{ __('admin_catalog.form.marked_for_removal') }}</span>
                                    <button type="button" @click="remove = false" class="text-xs font-semibold text-primary-800 underline underline-offset-2">{{ __('admin_catalog.form.undo') }}</button>
                                </div>

                                @if ($image->is_primary)
                                    <span class="absolute bottom-2 start-2 rounded-full bg-primary-900/80 px-2 py-0.5 text-[11px] font-medium text-white" x-show="!remove">{{ __('admin.products.images.primary') }}</span>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif

                {{-- Upload area --}}
                <div x-data="imageUploader()" class="space-y-4">
                    <span class="admin-label">{{ $product ? __('admin.products.form.add_more_images') : __('admin.products.form.images') }}</span>
                    <div @dragover.prevent="dragover = true"
                         @dragleave.prevent="dragover = false"
                         @drop.prevent="handleDrop"
                         @click="$refs.fileInput.click()"
                         @keydown.enter.prevent="$refs.fileInput.click()"
                         @keydown.space.prevent="$refs.fileInput.click()"
                         tabindex="0" role="button"
                         :class="dragover ? 'border-accent-400 bg-accent-50/60' : 'border-primary-800/15 bg-sand-50 hover:border-accent-400/60 hover:bg-sand-100/60'"
                         class="relative flex cursor-pointer flex-col items-center justify-center gap-2 rounded-2xl border-2 border-dashed px-6 py-10 text-center transition focus:outline-none focus-visible:ring-4 focus-visible:ring-accent-400/20">
                        <input type="file" x-ref="fileInput" multiple
                               accept="image/jpeg,image/png,image/webp,.jpg,.jpeg,.png,.webp"
                               @change="handleFiles" class="hidden" name="images[]">
                        <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-white text-accent-500 shadow-sm">
                            @include('admin.partials.icon', ['name' => 'arrow-up-tray', 'class' => 'h-6 w-6'])
                        </span>
                        <p class="text-sm font-semibold text-primary-800">{{ __('admin.products.images.drag_drop') }}</p>
                        <p class="text-xs text-primary-800/50">{{ __('admin.products.images.click_to_browse') }}</p>
                    </div>

                    @error('images')<p class="{{ $errorClass }}">{{ $message }}</p>@enderror
                    @error('images.*')<p class="{{ $errorClass }}">{{ $message }}</p>@enderror

                    <div x-show="selectedImages.length > 0" x-cloak>
                        <p class="mb-3 text-sm font-medium text-primary-800">
                            {{ $product ? __('admin.products.images.new_images') : __('admin.products.images.selected_images') }}
                            (<span x-text="selectedImages.length"></span>)
                        </p>
                        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-4">
                            <template x-for="(image, index) in selectedImages" :key="image.preview">
                                <div class="group relative aspect-square overflow-hidden rounded-xl border border-primary-800/[0.08] bg-sand-100">
                                    <img :src="image.preview" :alt="image.file.name" class="h-full w-full object-cover">
                                    <button type="button" @click="removeImage(index)"
                                            class="absolute end-2 top-2 flex h-8 w-8 items-center justify-center rounded-full bg-white/90 text-red-600 shadow-sm transition hover:bg-red-600 hover:text-white"
                                            aria-label="{{ __('admin_catalog.form.remove_photo') }}">
                                        @include('admin.partials.icon', ['name' => 'x-mark', 'class' => 'h-4 w-4'])
                                    </button>
                                    <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-primary-900/70 to-transparent p-2">
                                        <p class="truncate text-xs text-white" :title="image.file.name" x-text="image.file.name"></p>
                                        <p class="text-[11px] text-white/70" x-text="formatFileSize(image.file.size)"></p>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>

                {{-- Image link (legacy, used when the product has no uploaded photos) --}}
                <details class="group rounded-xl border border-primary-800/[0.08] bg-white" @if ($errors->has('image_url') || old('image_url', $product?->image_url)) open @endif>
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-4 py-3 text-sm font-medium text-primary-800">
                        <span class="flex items-center gap-2">
                            @include('admin.partials.icon', ['name' => 'link', 'class' => 'h-4 w-4 text-primary-800/50'])
                            {{ __('admin_catalog.form.image_link') }}
                        </span>
                        <span class="text-primary-800/40 transition group-open:rotate-180" aria-hidden="true">▾</span>
                    </summary>
                    <div class="space-y-3 border-t border-primary-800/[0.06] px-4 py-4">
                        @if ($product && $product->legacyImageUrl())
                            <img src="{{ $product->legacyImageUrl() }}" alt="{{ __('admin.products.images.image_preview_alt') }}" class="h-24 w-24 rounded-xl object-cover">
                        @endif
                        <label for="image_url" class="admin-label">{{ __('admin.products.form.image_url_legacy') }}</label>
                        <input id="image_url" name="image_url" type="text" dir="ltr"
                               value="{{ old('image_url', $product?->image_url) }}"
                               placeholder="{{ __('admin.products.form.placeholders.image_url') }}" class="admin-input">
                        <p class="admin-help">{{ __('admin.products.form.legacy_image_help') }}</p>
                        @error('image_url')<p class="{{ $errorClass }}">{{ $message }}</p>@enderror
                    </div>
                </details>
            </div>
        </section>

        {{-- Price reduction --}}
        <div id="sale" class="scroll-mt-24">
            @include('admin.products.partials.sale', ['product' => $product])
        </div>

        {{-- Sizes & colours --}}
        @include('admin.products.partials.variants', ['product' => $product])

        {{-- Specifications --}}
        <section class="admin-card" aria-labelledby="card-specs"
                 x-data="{ specs: @js($initialSpecifications), addSpec() { this.specs.push({ key: '', value: '' }); }, removeSpec(index) { this.specs.splice(index, 1); if (this.specs.length === 0) { this.specs.push({ key: '', value: '' }); } } }"
                 @ai-specifications.window="specs = $event.detail.length ? $event.detail : [{ key: '', value: '' }]">
            <div class="admin-card-header">
                <div>
                    <h2 id="card-specs" class="admin-card-title">{{ __('admin.products.form.specifications') }}</h2>
                    <p class="admin-help mt-0.5">{{ __('admin.products.form.specifications_help') }}</p>
                </div>
                <button type="button" @click="addSpec" class="btn-ghost btn-sm h-9 border border-primary-800/10 px-4">
                    @include('admin.partials.icon', ['name' => 'plus', 'class' => 'h-4 w-4'])
                    {{ __('admin.products.form.spec_add') }}
                </button>
            </div>
            <div class="admin-card-body space-y-3">
                <div class="hidden grid-cols-[minmax(0,1fr)_minmax(0,1.5fr)_2.25rem] gap-3 md:grid">
                    <span class="admin-label mb-0">{{ __('admin.products.form.spec_key') }}</span>
                    <span class="admin-label mb-0">{{ __('admin.products.form.spec_value') }}</span>
                </div>
                <template x-for="(spec, index) in specs" :key="index">
                    <div class="grid grid-cols-[minmax(0,1fr)_2.25rem] items-start gap-3 rounded-xl border border-primary-800/[0.06] p-3 md:grid-cols-[minmax(0,1fr)_minmax(0,1.5fr)_2.25rem] md:border-0 md:p-0">
                        <div>
                            <label class="admin-label md:sr-only" :for="`spec-key-${index}`">{{ __('admin.products.form.spec_key') }}</label>
                            <input type="text" :id="`spec-key-${index}`" :name="`specifications[${index}][key]`" x-model="spec.key"
                                   placeholder="{{ __('admin.products.form.placeholders.spec_key') }}" class="admin-input">
                        </div>
                        <div class="order-3 col-span-2 md:order-none md:col-span-1">
                            <label class="admin-label md:sr-only" :for="`spec-value-${index}`">{{ __('admin.products.form.spec_value') }}</label>
                            <input type="text" :id="`spec-value-${index}`" :name="`specifications[${index}][value]`" x-model="spec.value"
                                   placeholder="{{ __('admin.products.form.placeholders.spec_value') }}" class="admin-input">
                        </div>
                        <button type="button" @click="removeSpec(index)" class="icon-btn-danger mt-7 md:mt-0.5"
                                title="{{ __('admin.products.form.spec_remove') }}" aria-label="{{ __('admin.products.form.spec_remove') }}">
                            @include('admin.partials.icon', ['name' => 'trash', 'class' => 'h-4 w-4'])
                        </button>
                    </div>
                </template>
            </div>
        </section>
    </div>

    {{-- ===== Side column ===== --}}
    <aside class="min-w-0 space-y-6">
        {{-- Visibility --}}
        <section class="admin-card" aria-labelledby="card-visibility">
            <div class="admin-card-header">
                <h2 id="card-visibility" class="admin-card-title">{{ __('admin_catalog.form.visibility') }}</h2>
            </div>
            <div class="admin-card-body space-y-4">
                <label class="flex cursor-pointer items-start justify-between gap-4">
                    <span>
                        <span class="block text-sm font-medium text-primary-800">{{ __('admin_catalog.form.visible_label') }}</span>
                        <span class="admin-help block">{{ __('admin_catalog.form.visible_help') }}</span>
                    </span>
                    <input type="checkbox" name="is_active" value="1" {{ old('is_active', $product ? $product->is_active : true) ? 'checked' : '' }} class="peer sr-only">
                    <span class="relative mt-0.5 h-6 w-11 shrink-0 rounded-full bg-primary-800/15 transition after:absolute after:start-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition peer-checked:bg-emerald-500 peer-checked:after:translate-x-5 peer-focus-visible:ring-4 peer-focus-visible:ring-accent-400/25 rtl:peer-checked:after:-translate-x-5" aria-hidden="true"></span>
                </label>
                <div class="flex flex-col gap-2 border-t border-primary-800/[0.06] pt-4">
                    <button type="submit" class="btn-accent btn-sm w-full">
                        @include('admin.partials.icon', ['name' => 'check', 'class' => 'h-4 w-4'])
                        {{ $product ? __('admin.products.actions.update') : __('admin.products.actions.create') }}
                    </button>
                    <a href="{{ r('admin.products.index') }}" class="btn-ghost btn-sm w-full">{{ __('admin.products.actions.cancel') }}</a>
                </div>
            </div>
        </section>

        {{-- Price --}}
        <section class="admin-card" aria-labelledby="card-price">
            <div class="admin-card-header">
                <h2 id="card-price" class="admin-card-title">{{ __('admin_catalog.form.pricing') }}</h2>
                @if ($product?->saleIsRunning())
                    <span class="pill pill-accent">{{ __('admin_catalog.form.sale_running') }}</span>
                @endif
            </div>
            <div class="admin-card-body space-y-3">
                <div>
                    <label for="price" class="admin-label">{{ __('admin.products.form.price', ['currency' => '€']) }}</label>
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 start-3.5 flex items-center text-sm text-primary-800/40">€</span>
                        <input id="price" type="number" step="0.01" min="0" name="price" value="{{ old('price', $product?->price) }}" required
                               placeholder="{{ __('admin.products.form.placeholders.price') }}" class="admin-input ps-8 text-base font-semibold">
                    </div>
                    @error('price')<p class="{{ $errorClass }}">{{ $message }}</p>@enderror
                    <p class="admin-help">{{ __('admin_catalog.form.pricing_help') }}</p>
                </div>
                <a href="#sale" class="inline-flex items-center gap-1.5 text-sm font-medium text-accent-600 hover:text-accent-700">
                    @include('admin.partials.icon', ['name' => 'tag', 'class' => 'h-4 w-4'])
                    {{ __('admin_catalog.form.sale_edit') }}
                </a>
            </div>
        </section>

        {{-- Stock --}}
        <section class="admin-card" aria-labelledby="card-stock">
            <div class="admin-card-header">
                <h2 id="card-stock" class="admin-card-title">{{ __('admin_catalog.form.stock') }}</h2>
                @if ($product)
                    @if ($product->stock <= 0)
                        <span class="pill pill-danger">{{ __('admin.products.stock.out_of_stock') }}</span>
                    @elseif ($product->stock < 5)
                        <span class="pill pill-warning">{{ __('admin.products.stock.left', ['count' => $product->stock]) }}</span>
                    @else
                        <span class="pill pill-success">{{ __('admin_catalog.products.in_stock') }}</span>
                    @endif
                @endif
            </div>
            <div class="admin-card-body space-y-4">
                <div>
                    <label for="stock" class="admin-label">{{ __('admin.products.form.stock') }}</label>
                    <input id="stock" type="number" min="0" name="stock" value="{{ old('stock', $product?->stock) }}" required
                           placeholder="{{ __('admin.products.form.placeholders.stock') }}" class="admin-input">
                    @error('stock')<p class="{{ $errorClass }}">{{ $message }}</p>@enderror
                    <p class="admin-help">{{ __('admin_catalog.form.stock_help') }}</p>
                </div>
                @if ($product)
                    @include('admin.products.partials.waiting', ['product' => $product])
                @endif
            </div>
        </section>

        {{-- Category --}}
        <section class="admin-card" aria-labelledby="card-category">
            <div class="admin-card-header">
                <h2 id="card-category" class="admin-card-title">{{ __('admin_catalog.form.organisation') }}</h2>
            </div>
            <div class="admin-card-body">
                <label for="category_id" class="admin-label">{{ __('admin.products.form.category') }}</label>
                <select id="category_id" name="category_id" required class="admin-input">
                    <option value="">{{ __('admin.products.form.select_category') }}</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected(old('category_id', $product?->category_id) == $category->id)>{{ $category->display_name }}</option>
                    @endforeach
                </select>
                @error('category_id')<p class="{{ $errorClass }}">{{ $message }}</p>@enderror
            </div>
        </section>

        {{-- Link & SEO --}}
        <section class="admin-card" aria-labelledby="card-seo" x-data="{ slug: @js((string) old('slug', $product?->slug)) }">
            <div class="admin-card-header">
                <div>
                    <h2 id="card-seo" class="admin-card-title">{{ __('admin_catalog.form.seo') }}</h2>
                    <p class="admin-help mt-0.5">{{ __('admin_catalog.form.seo_help') }}</p>
                </div>
            </div>
            <div class="admin-card-body space-y-3">
                <div>
                    <label for="slug" class="admin-label">{{ __('admin.products.form.slug_optional') }}</label>
                    <input id="slug" name="slug" type="text" dir="ltr" x-model="slug"
                           value="{{ old('slug', $product?->slug) }}"
                           placeholder="{{ __('admin.products.form.placeholders.slug') }}" class="admin-input font-mono text-[13px]">
                    @error('slug')<p class="{{ $errorClass }}">{{ $message }}</p>@enderror
                </div>
                <div class="rounded-xl bg-sand-50 px-3 py-2.5">
                    <p class="text-[11px] font-medium text-primary-800/50">{{ __('admin_catalog.form.link_preview') }}</p>
                    <p class="mt-0.5 break-all font-mono text-xs text-primary-800/70" dir="ltr">{{ $shopBase }}<span class="text-accent-600" x-text="slug || '…'">{{ $product?->slug }}</span></p>
                </div>
                @if ($product)
                    <p class="admin-help">{{ __('admin.products.form.slug_change_safe') }}</p>
                    @if ($product->slugRedirects->isNotEmpty())
                        <p class="admin-help leading-relaxed">
                            {{ __('admin.products.form.slug_redirects') }}
                            @foreach ($product->slugRedirects as $redirect)
                                <code dir="ltr" class="px-1 rounded bg-primary-gray">{{ $redirect->old_slug }}</code>@unless($loop->last), @endunless
                            @endforeach
                        </p>
                    @endif
                @endif
            </div>
        </section>
    </aside>
</div>

{{-- Save bar: stays in view while scrolling the long form --}}
<div class="sticky bottom-0 z-10 -mx-4 mt-6 border-t border-primary-800/[0.06] bg-white/90 px-4 py-3 backdrop-blur sm:mx-0 sm:rounded-2xl sm:border sm:shadow-soft">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="hidden text-xs text-primary-800/50 sm:block">{{ __('admin_catalog.form.save_hint') }}</p>
        <div class="flex w-full items-center gap-2 sm:w-auto">
            <a href="{{ r('admin.products.index') }}" class="btn-ghost btn-sm flex-1 sm:flex-none">{{ __('admin.products.actions.cancel') }}</a>
            <button type="submit" class="btn-accent btn-sm flex-1 sm:flex-none">
                {{ $product ? __('admin.products.actions.update') : __('admin.products.actions.create') }}
            </button>
        </div>
    </div>
</div>

<div id="product-file-size-labels" class="hidden"
     data-bytes="{{ __('admin.products.file_sizes.bytes') }}"
     data-kb="{{ __('admin.products.file_sizes.kb') }}"
     data-mb="{{ __('admin.products.file_sizes.mb') }}"></div>

<script>
function imageUploader() {
    return {
        selectedFiles: [],
        selectedImages: [],
        dragover: false,

        handleDrop(e) {
            this.dragover = false;
            this.processFiles(Array.from(e.dataTransfer.files));
        },

        handleFiles() {
            this.processFiles(Array.from(this.$refs.fileInput.files));
        },

        processFiles(files) {
            files.forEach(file => {
                if (file.type.startsWith('image/') && file.size <= 5120 * 1024) {
                    this.selectedFiles.push(file);
                    this.selectedImages.push({ file: file, preview: URL.createObjectURL(file) });
                }
            });
            this.syncInputFiles();
        },

        removeImage(index) {
            URL.revokeObjectURL(this.selectedImages[index].preview);
            this.selectedFiles.splice(index, 1);
            this.selectedImages.splice(index, 1);
            this.syncInputFiles();
        },

        // The <input> sends exactly the photos shown in the preview.
        syncInputFiles() {
            const dataTransfer = new DataTransfer();
            this.selectedFiles.forEach((file) => dataTransfer.items.add(file));
            this.$refs.fileInput.files = dataTransfer.files;
        },

        formatFileSize(bytes) {
            const labels = document.getElementById('product-file-size-labels')?.dataset ?? {};
            const sizes = [labels.bytes ?? '', labels.kb ?? '', labels.mb ?? ''];
            if (bytes === 0) return '0 ' + sizes[0];
            const k = 1024;
            const i = Math.min(Math.floor(Math.log(bytes) / Math.log(k)), 2);
            return Math.round(bytes / Math.pow(k, i) * 100) / 100 + ' ' + sizes[i];
        }
    }
}
</script>
