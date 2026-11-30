{{-- Per-locale category names (stored in categories.name_translations), one tab per language. --}}
@php
    $languages = ['nl' => 'Nederlands', 'en' => 'English', 'ar' => 'العربية'];
    $values = collect($languages)->mapWithKeys(fn ($_, $code) => [$code => (string) old("name_translations.$code", ($category ?? null)?->name_translations[$code] ?? '')]);
    $firstTab = collect(array_keys($languages))->first(fn ($code) => $errors->has("name_translations.$code")) ?? 'nl';
@endphp
<fieldset class="space-y-3" x-data="{ tab: @js($firstTab), values: @js($values) }">
    <legend class="admin-label mb-0">{{ __('admin.categories.form.translations') }}</legend>
    <p class="admin-help mt-0">{{ __('admin.categories.form.translations_help') }}</p>

    <div class="segmented" role="tablist" aria-label="{{ __('admin.categories.form.translations') }}">
        @foreach ($languages as $code => $language)
            <button type="button" role="tab" id="name-tab-{{ $code }}" aria-controls="name-panel-{{ $code }}"
                    :aria-selected="tab === '{{ $code }}'" :class="tab === '{{ $code }}' ? 'is-active' : ''"
                    @click="tab = '{{ $code }}'" class="inline-flex items-center gap-2">
                <span class="uppercase" lang="{{ $code }}">{{ $code }}</span>
                <span class="h-1.5 w-1.5 rounded-full" :class="values.{{ $code }}.trim() ? 'bg-emerald-500' : 'bg-primary-800/20'" aria-hidden="true"></span>
            </button>
        @endforeach
    </div>

    @foreach ($languages as $code => $language)
        <div id="name-panel-{{ $code }}" role="tabpanel" aria-labelledby="name-tab-{{ $code }}" x-show="tab === '{{ $code }}'" @if ($code !== $firstTab) x-cloak @endif>
            <label for="name_translations_{{ $code }}" class="admin-label">{{ $language }}</label>
            <input
                id="name_translations_{{ $code }}"
                name="name_translations[{{ $code }}]"
                type="text"
                lang="{{ $code }}"
                dir="{{ $code === 'ar' ? 'rtl' : 'ltr' }}"
                x-model="values.{{ $code }}"
                value="{{ $values[$code] }}"
                placeholder="{{ __('admin_catalog.categories.translations_missing') }}"
                class="admin-input">
            @error("name_translations.$code")<p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
    @endforeach
</fieldset>
