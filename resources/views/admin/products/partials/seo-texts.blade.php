{{--
    Search-engine texts per language (title, description, shopping-feed title).
    With AI on, a saved product gets a button that writes them, together with
    a description of each photo (saved straight away).
--}}
@php
    $seoLocales = ['nl', 'en', 'ar'];
    $seoValues = [];
    foreach ($seoLocales as $seoLocale) {
        foreach (['title', 'description', 'feed_title'] as $seoField) {
            $seoValues[$seoLocale][$seoField] = (string) old("seo.$seoLocale.$seoField", $product?->seoText($seoField, $seoLocale) ?? '');
        }
    }
@endphp
<div class="space-y-3 border-t border-primary-800/[0.06] pt-4"
     x-data="seoTexts(@js([
         'values' => $seoValues,
         'url' => $product ? r('admin.products.ai-seo', ['product' => $product]) : null,
         'token' => csrf_token(),
     ]))">
    <div class="flex items-center justify-between gap-2">
        <p class="text-sm font-semibold text-primary-800">{{ __('ai_tools.seo.title') }}</p>
        <div class="segmented">
            @foreach ($seoLocales as $seoLocale)
                <button type="button" @click="lang = @js($seoLocale)" class="rounded-lg px-2 py-1 text-xs"
                        :class="lang === @js($seoLocale) ? 'bg-white font-semibold shadow-sm' : 'text-primary-800/60'">{{ strtoupper($seoLocale) }}</button>
            @endforeach
        </div>
    </div>
    @foreach ($seoLocales as $seoLocale)
        <div class="space-y-2" x-show="lang === @js($seoLocale)" @unless($loop->first) x-cloak @endunless dir="{{ $seoLocale === 'ar' ? 'rtl' : 'ltr' }}">
            <input type="text" name="seo[{{ $seoLocale }}][title]" x-model="values.{{ $seoLocale }}.title" maxlength="70"
                   placeholder="{{ __('ai_tools.seo.meta_title') }}" aria-label="{{ __('ai_tools.seo.meta_title') }} ({{ $seoLocale }})" class="admin-input text-sm">
            <textarea name="seo[{{ $seoLocale }}][description]" x-model="values.{{ $seoLocale }}.description" rows="3" maxlength="170"
                      placeholder="{{ __('ai_tools.seo.meta_description') }}" aria-label="{{ __('ai_tools.seo.meta_description') }} ({{ $seoLocale }})" class="admin-input text-sm"></textarea>
            <input type="text" name="seo[{{ $seoLocale }}][feed_title]" x-model="values.{{ $seoLocale }}.feed_title" maxlength="150"
                   placeholder="{{ __('ai_tools.seo.feed_title') }}" aria-label="{{ __('ai_tools.seo.feed_title') }} ({{ $seoLocale }})" class="admin-input text-sm">
        </div>
    @endforeach
    <p class="admin-help">{{ __('ai_tools.seo.help') }}</p>

    @if (\App\Support\Ai\Ai::enabled())
        @if ($product)
            <button type="button" @click="generate()" :disabled="busy" class="inline-flex w-full items-center justify-center gap-1.5 rounded-xl bg-gradient-to-br from-accent-400 to-oud-500 px-3 py-2 text-sm font-semibold text-white disabled:opacity-60">
                <span x-text="busy ? @js(__('ai.writer.writing')) : @js(__('ai_tools.seo.button'))">{{ __('ai_tools.seo.button') }}</span>
            </button>
            <p x-show="note" x-text="note" x-cloak class="rounded-xl px-3 py-2 text-xs" :class="failed ? 'bg-red-50 text-red-700' : 'bg-emerald-50 text-emerald-800'"></p>
        @else
            <p class="admin-help">{{ __('ai_tools.seo.save_first') }}</p>
        @endif
    @endif
</div>

@once
<script>
function seoTexts(config) {
    return {
        lang: 'nl',
        values: config.values,
        busy: false,
        note: '',
        failed: false,
        async generate() {
            this.busy = true;
            this.note = '';
            try {
                const response = await fetch(config.url, { method: 'POST', headers: { 'X-CSRF-TOKEN': config.token, Accept: 'application/json' } });
                const data = await response.json().catch(() => ({}));
                this.failed = !response.ok;
                if (response.ok) {
                    Object.keys(this.values).forEach((l) => Object.assign(this.values[l], data.seo?.[l] ?? {}));
                }
                this.note = data.message || @js(__('ai.writer.errors.failed'));
            } catch (e) {
                this.failed = true;
                this.note = @js(__('ai.writer.errors.failed'));
            } finally {
                this.busy = false;
            }
        },
    };
}
</script>
@endonce
