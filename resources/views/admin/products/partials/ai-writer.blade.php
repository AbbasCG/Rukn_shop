{{--
    "Write it for me": notes + the product photos go to the AI product writer,
    and the answer fills the name, descriptions and specifications. Nothing is
    saved until the owner presses Save. $product is null on create.
--}}
@php
    $savedPhotos = $product?->images()->count() ?? 0;
    $defaultLanguage = in_array(app()->getLocale(), \App\Support\Ai\ProductWriter::LANGUAGES, true) ? app()->getLocale() : 'nl';
@endphp
<div x-data="productWriter(@js([
        'url' => r('admin.products.ai-write'),
        'token' => csrf_token(),
        'productId' => $product?->id,
        'savedPhotos' => $savedPhotos,
        'maxPhotos' => \App\Support\Ai\ProductWriter::MAX_IMAGES,
        'language' => $defaultLanguage,
        'texts' => [
            'done' => __('ai.writer.done'),
            'failed' => __('ai.writer.errors.failed'),
            'busy' => __('ai.writer.errors.busy'),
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
        <div class="w-full max-w-xl overflow-hidden rounded-t-3xl bg-white shadow-lift sm:rounded-3xl">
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

                <div>
                    <span class="admin-label">{{ __('ai.writer.language') }}</span>
                    <div class="segmented w-full">
                        @foreach (\App\Support\Ai\ProductWriter::LANGUAGES as $code)
                            <label class="flex-1 cursor-pointer text-center">
                                <input type="radio" value="{{ $code }}" x-model="language" class="sr-only">
                                <span class="block rounded-lg px-3 py-1.5 text-sm transition" :class="language === @js($code) ? 'bg-white font-semibold text-primary-800 shadow-sm' : 'text-primary-800/60'">{{ __('ai.writer.languages.' . $code) }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <p class="flex items-center gap-2 rounded-xl bg-sand-50 px-3 py-2.5 text-xs text-primary-800/70">
                    @include('admin.partials.icon', ['name' => 'photo', 'class' => 'h-4 w-4 shrink-0'])
                    <span x-text="photosLabel()"></span>
                </p>
                <p class="text-xs text-primary-800/55">{{ __('ai.writer.replace_note') }}</p>
                <p x-show="error" x-text="error" class="rounded-xl bg-red-50 px-3 py-2 text-sm text-red-700" role="alert"></p>
            </div>

            <div class="flex items-center justify-end gap-2 border-t border-primary-800/[0.06] px-6 py-4">
                <button type="button" @click="close()" class="btn-ghost btn-sm border border-primary-800/10">{{ __('ai.writer.cancel') }}</button>
                <button type="button" @click="write()" :disabled="busy || notes.trim().length < 3"
                        class="btn-accent btn-sm disabled:cursor-not-allowed disabled:opacity-50">
                    <svg x-show="busy" x-cloak class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="2.5" class="opacity-25"/><path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/></svg>
                    <span x-text="busy ? @js(__('ai.writer.writing')) : @js(__('ai.writer.write'))">{{ __('ai.writer.write') }}</span>
                </button>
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

    return {
        isOpen: false,
        busy: false,
        notes: '',
        language: config.language,
        error: '',
        newFiles: [],

        open() {
            this.error = '';
            this.newFiles = Array.from(document.querySelector('input[name="images[]"]')?.files ?? []).slice(0, config.maxPhotos);
            this.isOpen = true;
            this.$nextTick(() => this.$refs.notes.focus());
        },

        close() {
            if (!this.busy) this.isOpen = false;
        },

        photoCount() {
            return Math.min(config.maxPhotos, this.newFiles.length + config.savedPhotos);
        },

        photosLabel() {
            const n = this.photoCount();
            return n === 0 ? photoLabels[0] : n === 1 ? photoLabels[1] : photoLabels.many.replace('__N__', n);
        },

        async write() {
            this.busy = true;
            this.error = '';
            const form = new FormData();
            form.append('notes', this.notes.trim());
            form.append('language', this.language);
            const category = document.getElementById('category_id')?.value;
            if (category) form.append('category_id', category);
            if (config.productId) form.append('product_id', config.productId);
            this.newFiles.forEach((file) => form.append('images[]', file));

            try {
                const response = await fetch(config.url, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': config.token, Accept: 'application/json' },
                    body: form,
                });
                const data = await response.json().catch(() => ({}));
                if (!response.ok) {
                    this.error = data.message || (data.errors ? Object.values(data.errors)[0][0] : null) || (response.status === 429 ? config.texts.busy : config.texts.failed);
                    return;
                }
                this.fill(data);
                this.isOpen = false;
                window.dispatchEvent(new CustomEvent('toast', { detail: { type: 'success', message: config.texts.done } }));
            } catch (e) {
                this.error = config.texts.failed;
            } finally {
                this.busy = false;
            }
        },

        fill(data) {
            const set = (id, value) => {
                const field = document.getElementById(id);
                if (!field || typeof value !== 'string') return;
                field.value = value;
                field.dispatchEvent(new Event('input', { bubbles: true }));
            };
            set('name', data.name);
            set('short_description', data.short_description);
            set('long_description', data.long_description);
            window.dispatchEvent(new CustomEvent('ai-specifications', { detail: data.specifications ?? [] }));
            document.getElementById('name')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
        },
    };
}
</script>
@endonce
