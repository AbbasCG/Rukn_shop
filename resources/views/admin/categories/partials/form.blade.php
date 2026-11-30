{{-- Category form body (create + edit). Place inside the <form>. Optional $category. --}}
@php
    $category = $category ?? null;
    $error = 'mt-1.5 text-sm text-red-600';
@endphp
<div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem] lg:items-start">
    <section class="admin-card min-w-0" aria-labelledby="card-category-details">
        <div class="admin-card-header">
            <h2 id="card-category-details" class="admin-card-title">{{ __('admin_catalog.categories.details') }}</h2>
        </div>
        <div class="admin-card-body space-y-6">
            <div>
                <label for="name" class="admin-label">{{ __('admin.categories.form.name') }}</label>
                <input id="name" name="name" type="text" value="{{ old('name', $category?->name) }}" required
                       placeholder="{{ __('admin.categories.form.placeholders.name') }}" class="admin-input text-base">
                @error('name')<p class="{{ $error }}">{{ $message }}</p>@enderror
            </div>

            @include('admin.categories.partials.name-translations', ['category' => $category])

            <div>
                <label for="description" class="admin-label">{{ __('admin.categories.form.description') }}</label>
                <textarea id="description" name="description" rows="4"
                          placeholder="{{ __('admin.categories.form.placeholders.description') }}"
                          class="admin-input">{{ old('description', $category?->description) }}</textarea>
                @error('description')<p class="{{ $error }}">{{ $message }}</p>@enderror
            </div>
        </div>
    </section>

    <aside class="min-w-0 space-y-6 lg:sticky lg:top-24">
        <section class="admin-card" aria-labelledby="card-category-publish">
            <div class="admin-card-header">
                <h2 id="card-category-publish" class="admin-card-title">{{ __('admin_catalog.categories.publish') }}</h2>
            </div>
            <div class="admin-card-body space-y-4">
                <div>
                    <span class="admin-label">{{ __('admin.categories.form.status') }}</span>
                    <label class="flex cursor-pointer items-start justify-between gap-4">
                        <span>
                            <span class="block text-sm font-medium text-primary-800">{{ __('admin_catalog.categories.visible_label') }}</span>
                            <span class="admin-help block">{{ __('admin_catalog.categories.visible_help') }}</span>
                        </span>
                        <input type="checkbox" name="is_active" value="1" {{ old('is_active', $category ? $category->is_active : true) ? 'checked' : '' }} class="peer sr-only">
                        <span class="relative mt-0.5 h-6 w-11 shrink-0 rounded-full bg-primary-800/15 transition after:absolute after:start-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition peer-checked:bg-emerald-500 peer-checked:after:translate-x-5 peer-focus-visible:ring-4 peer-focus-visible:ring-accent-400/25 rtl:peer-checked:after:-translate-x-5" aria-hidden="true"></span>
                    </label>
                </div>
                <div class="flex flex-col gap-2 border-t border-primary-800/[0.06] pt-4">
                    <button type="submit" class="btn-accent btn-sm w-full">
                        @include('admin.partials.icon', ['name' => 'check', 'class' => 'h-4 w-4'])
                        {{ $category ? __('admin.categories.actions.update') : __('admin.categories.actions.create') }}
                    </button>
                    <a href="{{ r('admin.categories.index') }}" class="btn-ghost btn-sm w-full">{{ __('admin.categories.actions.cancel') }}</a>
                </div>
            </div>
        </section>

        <section class="admin-card" aria-labelledby="card-category-slug">
            <div class="admin-card-header">
                <h2 id="card-category-slug" class="admin-card-title">{{ __('admin_catalog.form.seo') }}</h2>
            </div>
            <div class="admin-card-body">
                <label for="slug" class="admin-label">{{ __('admin.categories.form.slug_optional') }}</label>
                <input id="slug" name="slug" type="text" dir="ltr" value="{{ old('slug', $category?->slug) }}"
                       placeholder="{{ __('admin.categories.form.placeholders.slug') }}" class="admin-input font-mono text-[13px]">
                @error('slug')<p class="{{ $error }}">{{ $message }}</p>@enderror
                @if ($category)
                    <p class="admin-help">{{ trans_choice('admin_catalog.categories.products_count', $category->products()->count(), ['count' => $category->products()->count()]) }}</p>
                @endif
            </div>
        </section>
    </aside>
</div>
