{{-- Social media posts for a saved product (AI). Shown to copy; nothing is posted or saved. --}}
<section class="admin-card" aria-labelledby="card-social"
         x-data="socialPosts(@js(['url' => r('admin.products.ai-social', ['product' => $product]), 'token' => csrf_token()]))">
    <div class="admin-card-header">
        <div>
            <h2 id="card-social" class="admin-card-title">{{ __('ai_tools.social.title') }}</h2>
            <p class="admin-help mt-0.5">{{ __('ai_tools.social.help') }}</p>
        </div>
    </div>
    <div class="admin-card-body space-y-3">
        <button type="button" @click="generate()" :disabled="busy" class="inline-flex w-full items-center justify-center gap-1.5 rounded-xl bg-gradient-to-br from-accent-400 to-oud-500 px-3 py-2 text-sm font-semibold text-white disabled:opacity-60">
            <span x-text="busy ? @js(__('ai.writer.writing')) : (result ? @js(__('ai_tools.social.again')) : @js(__('ai_tools.social.button')))">{{ __('ai_tools.social.button') }}</span>
        </button>
        <p x-show="error" x-text="error" x-cloak class="rounded-xl bg-red-50 px-3 py-2 text-xs text-red-700"></p>

        <template x-if="result">
            <div class="space-y-3">
                <div class="segmented w-full">
                    @foreach (['nl', 'en', 'ar'] as $postLocale)
                        <button type="button" @click="lang = @js($postLocale)" class="flex-1 rounded-lg px-2 py-1 text-xs"
                                :class="lang === @js($postLocale) ? 'bg-white font-semibold shadow-sm' : 'text-primary-800/60'">{{ strtoupper($postLocale) }}</button>
                    @endforeach
                </div>
                <div :dir="lang === 'ar' ? 'rtl' : 'ltr'" class="space-y-2">
                    <p class="text-xs font-semibold text-primary-800/60">Instagram</p>
                    <p class="whitespace-pre-line rounded-xl bg-sand-50 p-3 text-sm" x-text="result.posts[lang].caption"></p>
                    <button type="button" @click="copy(result.posts[lang].caption + '\n\n' + result.hashtags.join(' '))" class="text-xs font-medium text-accent-600 hover:underline">{{ __('ai_tools.social.copy') }}</button>
                    <p class="text-xs font-semibold text-primary-800/60">TikTok</p>
                    <p class="rounded-xl bg-sand-50 p-3 text-sm" x-text="result.posts[lang].short"></p>
                    <button type="button" @click="copy(result.posts[lang].short)" class="text-xs font-medium text-accent-600 hover:underline">{{ __('ai_tools.social.copy') }}</button>
                </div>
                <p class="text-xs leading-relaxed text-primary-800/70" dir="ltr" x-text="result.hashtags.join(' ')"></p>
                <div class="rounded-xl border border-primary-800/10 p-3">
                    <p class="text-xs font-semibold text-primary-800">{{ __('ai_tools.social.reel') }}</p>
                    <p class="mt-1 whitespace-pre-line text-xs leading-relaxed text-primary-800/70" x-text="result.reel_idea"></p>
                </div>
                <p x-show="copied" x-cloak class="text-xs text-emerald-700">{{ __('ai.reply.copied') }}</p>
            </div>
        </template>
    </div>
</section>

<script>
function socialPosts(config) {
    return {
        busy: false, error: '', result: null, lang: 'nl', copied: false,
        async generate() {
            this.busy = true;
            this.error = '';
            try {
                const response = await fetch(config.url, { method: 'POST', headers: { 'X-CSRF-TOKEN': config.token, Accept: 'application/json' } });
                const data = await response.json().catch(() => ({}));
                if (response.ok) { this.result = data; } else { this.error = data.message || @js(__('ai.writer.errors.failed')); }
            } catch (e) {
                this.error = @js(__('ai.writer.errors.failed'));
            } finally {
                this.busy = false;
            }
        },
        async copy(text) {
            await navigator.clipboard.writeText(text);
            this.copied = true;
            setTimeout(() => (this.copied = false), 2000);
        },
    };
}
</script>
