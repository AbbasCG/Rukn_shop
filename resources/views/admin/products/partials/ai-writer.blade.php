{{--
    AI product writer. Two ways:
    - "Write in all three languages": from the notes and photos;
    - "Fill in missing": translates the languages already written into the missing ones.
    The answer fills the language tabs of the form (productTexts); nothing is
    saved until the owner presses Save. $product is null on create.
--}}
@php
    $savedPhotos = $product?->images()->count() ?? 0;
@endphp
<div x-data="productWriter(@js([
        'url' => r('admin.products.ai-write'),
        'token' => csrf_token(),
        'productId' => $product?->id,
        'savedPhotos' => $savedPhotos,
        'maxPhotos' => \App\Support\Ai\ProductWriter::MAX_IMAGES,
        'languages' => \App\Support\Ai\ProductWriter::LANGUAGES,
        'languageNames' => __('admin_catalog.form.language_names'),
        'texts' => [
            'done' => __('ai.writer.done'),
            'failed' => __('ai.writer.errors.failed'),
            'busy' => __('ai.writer.errors.busy'),
            'completeHelp' => __('ai.writer.complete_help', ['languages' => '__LANGS__']),
        ],
    ]))" @keydown.escape.window="close()">
    <button type="button" @click="open()"
            class="inline-flex items-center gap-1.5 rounded-xl bg-gradient-to-br from-accent-400 to-oud-500 px-3.5 py-2 text-sm font-semibold text-white shadow-soft transition hover:brightness-105 focus:outline-none focus-visible:ring-4 focus-visible:ring-accent-400/30">
        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2l1.8 5.4L19 9l-5.2 1.6L12 16l-1.8-5.4L5 9l5.2-1.6zM19 14l.9 2.6L22.5 17.5l-2.6.9L19 21l-.9-2.6-2.6-.9 2.6-.9z"/></svg>
        {{ __('ai.writer.button') }}
    </button>

    <div x-show="isOpen" x-cloak x-transition.opacity
         class="fixed inset-0 z-[80] flex items-end justify-center bg-primary-900/50 p-0 backdrop-blur-sm sm:items-center sm:p-6"
         role="dialog" aria-modal="true" aria-labelledby="ai-writer-title" @click.self="close()">
        <div class="max-h-[95vh] w-full max-w-xl overflow-y-auto rounded-t-3xl bg-white shadow-lift sm:rounded-3xl">
            <div class="flex items-start justify-between gap-4 border-b border-primary-800/[0.06] px-6 py-5">
                <div>
                    <h2 id="ai-writer-title" class="flex items-center gap-2 text-lg font-semibold text-primary-800">
                        <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-gradient-to-br from-accent-400 to-oud-500 text-white">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2l1.8 5.4L19 9l-5.2 1.6L12 16l-1.8-5.4L5 9l5.2-1.6z"/></svg>
                        </span>
                        {{ __('ai.writer.title') }}
                    </h2>
                    <p class="mt-1.5 text-sm leading-relaxed text-primary-800/65">{{ __('ai.writer.intro') }}</p>
                </div>
                <button type="button" @click="close()" class="icon-btn shrink-0" aria-label="{{ __('ai.writer.cancel') }}">
                    @include('admin.partials.icon', ['name' => 'x-mark', 'class' => 'h-5 w-5'])
                </button>
            </div>

            <div class="space-y-5 px-6 py-5">
                <div>
                    <label for="ai-writer-notes" class="admin-label">{{ __('ai.writer.notes') }}</label>
                    <textarea id="ai-writer-notes" x-ref="notes" x-model="notes" rows="4" maxlength="2000" dir="auto"
                              placeholder="{{ __('ai.writer.notes_placeholder') }}" class="admin-input leading-relaxed"></textarea>
                </div>

                <p class="flex items-center gap-2 rounded-xl bg-sand-50 px-3 py-2.5 text-xs text-primary-800/70">
                    @include('admin.partials.icon', ['name' => 'photo', 'class' => 'h-4 w-4 shrink-0'])
                    <span x-text="photosLabel()"></span>
                </p>

                {{-- 1. Write all three --}}
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-primary-800/10 p-4">
                    <p class="max-w-xs text-xs leading-relaxed text-primary-800/60">{{ __('ai.writer.write_all_note') }}</p>
                    <button type="button" @click="run('write')" :disabled="busy !== null || notes.trim().length < 3"
                            class="btn-accent btn-sm disabled:cursor-not-allowed disabled:opacity-50">
                        <svg x-show="busy === 'write'" x-cloak class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="2.5" class="opacity-25"/><path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/></svg>
                        <span x-text="busy === 'write' ? @js(__('ai.writer.writing')) : @js(__('ai.writer.write_all'))">{{ __('ai.writer.write_all') }}</span>
                    </button>
                </div>

                {{-- 2. Fill in the missing languages --}}
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-primary-800/10 p-4">
                    <div class="max-w-xs">
                        <p class="text-sm font-semibold text-primary-800">{{ __('ai.writer.complete_title') }}</p>
                        <p class="mt-0.5 text-xs leading-relaxed text-primary-800/60" x-text="completeLabel()"></p>
                    </div>
                    <button type="button" @click="run('complete')" :disabled="busy !== null || missing.length === 0 || written.length === 0"
                            class="btn-ghost btn-sm border border-primary-800/15 disabled:cursor-not-allowed disabled:opacity-50">
                        <svg x-show="busy === 'complete'" x-cloak class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="2.5" class="opacity-25"/><path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/></svg>
                        <span x-text="busy === 'complete' ? @js(__('ai.writer.writing')) : @js(__('ai.writer.complete'))">{{ __('ai.writer.complete') }}</span>
                    </button>
                </div>

                <p x-show="error" x-text="error" class="rounded-xl bg-red-50 px-3 py-2 text-sm text-red-700" role="alert"></p>
            </div>
        </div>
    </div>
</div>

@once
<script>
function productWriter(config) {
    const photoLabels = @js([
        0 => trans_choice('ai.writer.photos', 0),
        1 => trans_choice('ai.writer.photos', 1),
        'many' => trans_choice('ai.writer.photos', 2, ['count' => '__N__']),
    ]);
    const completeNone = @js(__('ai.writer.complete_none'));
    const completeAllDone = @js(__('ai.writer.complete_all_done'));
    const form = () => Alpine.$data(document.querySelector('[data-product-texts]'));

    return {
        isOpen: false,
        busy: null, // 'write' | 'complete' | null
        notes: '',
        error: '',
        newFiles: [],
        written: [],
        missing: [],

        open() {
            this.error = '';
            this.newFiles = Array.from(document.querySelector('input[name="images[]"]')?.files ?? []).slice(0, config.maxPhotos);
            const texts = form().snapshot();
            const isWritten = (t) => Boolean((t?.name || '').trim() && (t?.short_description || '').trim());
            this.written = config.languages.filter((l) => isWritten(texts[l]));
            this.missing = config.languages.filter((l) => !isWritten(texts[l]));
            this.isOpen = true;
            this.$nextTick(() => this.$refs.notes.focus());
        },

        close() {
            if (!this.busy) this.isOpen = false;
        },

        photosLabel() {
            const n = Math.min(config.maxPhotos, this.newFiles.length + config.savedPhotos);
            return n === 0 ? photoLabels[0] : n === 1 ? photoLabels[1] : photoLabels.many.replace('__N__', n);
        },

        completeLabel() {
            if (this.written.length === 0) return completeNone;
            if (this.missing.length === 0) return completeAllDone;
            return config.texts.completeHelp.replace('__LANGS__', this.missing.map((l) => config.languageNames[l] ?? l).join(' · '));
        },

        async run(mode) {
            this.busy = mode;
            this.error = '';
            const data = new FormData();
            data.append('mode', mode);
            if (this.notes.trim()) data.append('notes', this.notes.trim());
            if (mode === 'complete') {
                const texts = form().snapshot();
                Object.entries(texts).forEach(([locale, t]) => {
                    ['name', 'short_description', 'long_description'].forEach((field) => data.append(`texts[${locale}][${field}]`, t[field] || ''));
                    (t.specifications || []).forEach((s, i) => {
                        data.append(`texts[${locale}][specifications][${i}][key]`, s.key);
                        data.append(`texts[${locale}][specifications][${i}][value]`, s.value);
                    });
                });
            }
            const category = document.getElementById('category_id')?.value;
            if (category) data.append('category_id', category);
            if (config.productId) data.append('product_id', config.productId);
            this.newFiles.forEach((file) => data.append('images[]', file));

            try {
                const response = await fetch(config.url, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': config.token, Accept: 'application/json' },
                    body: data,
                });
                const result = await response.json().catch(() => ({}));
                if (!response.ok) {
                    this.error = result.message || (result.errors ? Object.values(result.errors)[0][0] : null) || (response.status === 429 ? config.texts.busy : config.texts.failed);
                    return;
                }
                window.dispatchEvent(new CustomEvent('ai-product-texts', { detail: result }));
                this.isOpen = false;
                window.dispatchEvent(new CustomEvent('toast', { detail: { type: 'success', message: config.texts.done } }));
            } catch (e) {
                this.error = config.texts.failed;
            } finally {
                this.busy = null;
            }
        },
    };
}
</script>
@endonce
