{{--
    Shopping assistant (AI chat), shown when the owner switches it on in
    admin → AI. The conversation is kept in this browser tab only
    (sessionStorage); the server stores nothing.
--}}
@if (\App\Support\Ai\Ai::on('assistant'))
    @php
        $assistantWhatsapp = config('services.whatsapp.number') ? 'https://wa.me/' . preg_replace('/\D/', '', (string) config('services.whatsapp.number')) : null;
    @endphp
    <div x-data="shopAssistant(@js([
            'url' => r('assistant.reply'),
            'token' => csrf_token(),
            'failed' => __('ai_tools.assistant.failed'),
        ]))"
         @keydown.escape.window="open = false" data-screenshot-ignore>
        <button type="button" @click="toggle()" :aria-expanded="open" aria-controls="shop-assistant"
                class="fixed bottom-4 start-4 z-[60] inline-flex h-11 items-center gap-2 rounded-full bg-white px-3.5 text-sm font-medium text-primary-800 shadow-lift ring-1 ring-primary-800/10 transition hover:bg-sand-50 focus:outline-none focus-visible:ring-4 focus-visible:ring-accent-400/40 sm:bottom-6 sm:start-6">
            <svg class="h-5 w-5 shrink-0 text-accent-500" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H8.25m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H12m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 0 1-2.555-.337A5.972 5.972 0 0 1 5.41 20.97a5.969 5.969 0 0 1-.474-.065 4.48 4.48 0 0 0 .978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25Z"/></svg>
            <span class="hidden sm:inline">{{ __('ai_tools.assistant.button') }}</span>
            <span class="sr-only sm:hidden">{{ __('ai_tools.assistant.button') }}</span>
        </button>

        <section id="shop-assistant" x-show="open" x-cloak x-transition.opacity.duration.150ms
                 class="fixed inset-x-2 bottom-20 z-[80] flex max-h-[75vh] flex-col overflow-hidden rounded-3xl bg-white text-primary-800 shadow-lift ring-1 ring-primary-800/10 sm:inset-x-auto sm:bottom-20 sm:start-6 sm:w-[380px]"
                 role="dialog" aria-labelledby="shop-assistant-title">
            <header class="flex items-start justify-between gap-3 border-b border-primary-800/[0.06] px-5 py-4">
                <div>
                    <h2 id="shop-assistant-title" class="font-semibold">{{ __('ai_tools.assistant.title') }}</h2>
                    <p class="mt-0.5 text-xs text-primary-800/55">{{ __('ai_tools.assistant.disclosure') }}</p>
                </div>
                <button type="button" @click="open = false" class="rounded-full p-1.5 text-primary-800/50 hover:bg-sand-100 hover:text-primary-800" aria-label="{{ __('ai_tools.assistant.close') }}">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                </button>
            </header>

            <div x-ref="log" class="flex-1 space-y-3 overflow-y-auto px-5 py-4" aria-live="polite">
                <p class="max-w-[85%] rounded-2xl rounded-ss-md bg-sand-100 px-3.5 py-2.5 text-sm leading-relaxed">{{ __('ai_tools.assistant.hello') }}</p>
                <template x-for="(message, index) in messages" :key="index">
                    <div :class="message.role === 'user' ? 'flex justify-end' : ''">
                        <div class="max-w-[85%] space-y-2">
                            <p class="whitespace-pre-line rounded-2xl px-3.5 py-2.5 text-sm leading-relaxed" dir="auto"
                               :class="message.role === 'user' ? 'rounded-se-md bg-primary-800 text-white' : 'rounded-ss-md bg-sand-100'" x-text="message.content"></p>
                            <template x-for="product in (message.products || [])" :key="product.url">
                                <a :href="product.url" class="flex items-center gap-3 rounded-2xl p-2 ring-1 ring-primary-800/10 transition hover:bg-sand-50">
                                    <img :src="product.image" alt="" class="h-14 w-11 shrink-0 rounded-lg object-cover" loading="lazy">
                                    <span class="min-w-0">
                                        <span class="block truncate text-sm font-semibold" dir="auto" x-text="product.name"></span>
                                        <span class="block text-xs text-primary-800/60" x-text="product.price"></span>
                                    </span>
                                </a>
                            </template>
                            @if ($assistantWhatsapp)
                                <a x-show="message.handoff" href="{{ $assistantWhatsapp }}" target="_blank" rel="noopener"
                                   class="inline-flex items-center gap-1.5 rounded-full bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-700">
                                    {{ __('ai_tools.assistant.whatsapp') }}
                                </a>
                            @else
                                <a x-show="message.handoff" href="{{ r('contact') }}" class="inline-flex text-xs font-semibold text-accent-600 underline">{{ __('ai_tools.assistant.contact') }}</a>
                            @endif
                        </div>
                    </div>
                </template>
                <p x-show="busy" class="inline-flex gap-1 rounded-2xl bg-sand-100 px-3.5 py-3" aria-label="{{ __('ai_tools.assistant.thinking') }}">
                    <span class="h-1.5 w-1.5 animate-bounce rounded-full bg-primary-800/40"></span>
                    <span class="h-1.5 w-1.5 animate-bounce rounded-full bg-primary-800/40 [animation-delay:120ms]"></span>
                    <span class="h-1.5 w-1.5 animate-bounce rounded-full bg-primary-800/40 [animation-delay:240ms]"></span>
                </p>
            </div>

            <form @submit.prevent="send()" class="flex items-end gap-2 border-t border-primary-800/[0.06] p-3">
                <label for="shop-assistant-input" class="sr-only">{{ __('ai_tools.assistant.placeholder') }}</label>
                <textarea id="shop-assistant-input" x-ref="input" x-model="draft" rows="1" maxlength="1000" dir="auto"
                          @keydown.enter.prevent="if (! $event.shiftKey) send()"
                          placeholder="{{ __('ai_tools.assistant.placeholder') }}"
                          class="max-h-32 min-h-[2.75rem] flex-1 resize-none rounded-2xl border-primary-800/15 text-sm focus:border-accent-400 focus:ring-accent-400/30"></textarea>
                <button type="submit" :disabled="busy || ! draft.trim()" class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-primary-800 text-white disabled:opacity-40" aria-label="{{ __('ai_tools.assistant.send') }}">
                    <svg class="h-5 w-5 rtl:-scale-x-100" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 12 3.269 3.125A59.769 59.769 0 0 1 21.485 12 59.768 59.768 0 0 1 3.27 20.875L5.999 12Zm0 0h7.5"/></svg>
                </button>
            </form>
            <p class="px-5 pb-3 text-[11px] text-primary-800/45">
                {{ __('ai_tools.assistant.privacy') }}
                <a href="{{ r('privacy-policy') }}" class="underline">{{ __('ai_tools.assistant.privacy_link') }}</a>
            </p>
        </section>
    </div>

    @once
    <script>
    function shopAssistant(config) {
        const key = 'rukn-assistant';
        return {
            open: false,
            busy: false,
            draft: '',
            messages: JSON.parse(sessionStorage.getItem(key) || '[]'),
            toggle() {
                this.open = ! this.open;
                if (this.open) this.$nextTick(() => { this.scroll(); this.$refs.input.focus(); });
            },
            scroll() { this.$refs.log.scrollTop = this.$refs.log.scrollHeight; },
            save() { sessionStorage.setItem(key, JSON.stringify(this.messages.slice(-30))); },
            async send() {
                const text = this.draft.trim();
                if (! text || this.busy) return;
                this.messages.push({ role: 'user', content: text });
                this.draft = '';
                this.busy = true;
                this.save();
                this.$nextTick(() => this.scroll());
                try {
                    const response = await fetch(config.url, {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': config.token, 'Content-Type': 'application/json', Accept: 'application/json' },
                        body: JSON.stringify({ messages: this.messages.slice(-12).map(({ role, content }) => ({ role, content })) }),
                    });
                    const data = await response.json().catch(() => ({}));
                    this.messages.push(response.ok
                        ? { role: 'assistant', content: data.reply, products: data.products || [], handoff: !! data.handoff }
                        : { role: 'assistant', content: data.message || config.failed, handoff: true });
                } catch (e) {
                    this.messages.push({ role: 'assistant', content: config.failed, handoff: true });
                } finally {
                    this.busy = false;
                    this.save();
                    this.$nextTick(() => this.scroll());
                }
            },
        };
    }
    </script>
    @endonce
@endif
