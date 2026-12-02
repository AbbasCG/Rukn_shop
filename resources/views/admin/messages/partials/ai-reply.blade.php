{{--
    "Suggest a reply" for one contact message (shown when the AI key is set).
    The draft is editable; it is sent from the team member's own email.
--}}
<div class="border-t border-primary-800/[0.06] px-5 py-3"
     x-data="replyDrafter(@js([
         'url' => r('admin.messages.ai-reply', ['message' => $message]),
         'token' => csrf_token(),
         'email' => $message->email,
     ]))">
    <button type="button" x-show="!draft" @click="suggest()" :disabled="busy"
            class="inline-flex items-center gap-1.5 rounded-xl bg-gradient-to-br from-accent-400 to-oud-500 px-3.5 py-2 text-sm font-semibold text-white shadow-soft transition hover:brightness-105 disabled:cursor-wait disabled:opacity-70">
        <svg x-show="!busy" class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2l1.8 5.4L19 9l-5.2 1.6L12 16l-1.8-5.4L5 9l5.2-1.6zM19 14l.9 2.6L22.5 17.5l-2.6.9L19 21l-.9-2.6-2.6-.9 2.6-.9z"/></svg>
        <svg x-show="busy" x-cloak class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="2.5" class="opacity-25"/><path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/></svg>
        <span x-text="busy ? @js(__('ai.reply.writing')) : @js(__('ai.reply.button'))">{{ __('ai.reply.button') }}</span>
    </button>
    <p x-show="error" x-cloak x-text="error" class="mt-2 rounded-xl bg-red-50 px-3 py-2 text-sm text-red-700" role="alert"></p>

    <div x-show="draft" x-cloak x-transition.opacity class="space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <p class="flex items-center gap-2 text-sm font-semibold text-primary-800">
                {{ __('ai.reply.title') }}
                <span class="pill pill-accent" x-text="draft?.category_label"></span>
            </p>
            <button type="button" @click="draft = null" class="text-xs font-medium text-primary-800/60 hover:text-primary-800">{{ __('ai.reply.close') }}</button>
        </div>
        <p class="text-xs text-primary-800/55">{{ __('ai.reply.note') }}</p>

        <div x-show="draft?.to_check" class="rounded-xl bg-amber-50 px-3 py-2 text-xs leading-relaxed text-amber-900 ring-1 ring-amber-200">
            <span class="font-semibold">{{ __('ai.reply.to_check') }}:</span> <span x-text="draft?.to_check" dir="ltr"></span>
        </div>

        <div>
            <label class="admin-label" :for="`reply-subject-${uid}`">{{ __('ai.reply.subject') }}</label>
            <input type="text" :id="`reply-subject-${uid}`" x-model="subject" dir="auto" class="admin-input">
        </div>
        <div>
            <label class="admin-label" :for="`reply-body-${uid}`">{{ __('ai.reply.body') }}</label>
            <textarea :id="`reply-body-${uid}`" x-model="body" rows="9" dir="auto" class="admin-input leading-relaxed"></textarea>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a :href="mailto()" class="btn-accent btn-sm !h-9 !px-4">
                @include('admin.partials.icon', ['name' => 'envelope', 'class' => 'h-4 w-4'])
                {{ __('ai.reply.open_mail') }}
            </a>
            <button type="button" @click="copy()" class="btn-ghost btn-sm !h-9 !px-4 border border-primary-800/10">
                @include('admin.partials.icon', ['name' => 'clipboard', 'class' => 'h-4 w-4'])
                <span x-text="copied ? @js(__('ai.reply.copied')) : @js(__('ai.reply.copy'))">{{ __('ai.reply.copy') }}</span>
            </button>
            <button type="button" @click="suggest()" :disabled="busy" class="ms-auto text-xs font-medium text-accent-600 hover:underline disabled:opacity-50"
                    x-text="busy ? @js(__('ai.reply.writing')) : @js(__('ai.reply.again'))">{{ __('ai.reply.again') }}</button>
        </div>
    </div>
</div>

@once
<script>
function replyDrafter(config) {
    return {
        uid: Math.random().toString(36).slice(2, 8),
        busy: false,
        error: '',
        draft: null,
        subject: '',
        body: '',
        copied: false,

        async suggest() {
            this.busy = true;
            this.error = '';
            try {
                const response = await fetch(config.url, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': config.token, Accept: 'application/json' },
                });
                const data = await response.json().catch(() => ({}));
                if (!response.ok) {
                    this.error = data.message || @js(__('ai.writer.errors.failed'));
                    return;
                }
                this.draft = data;
                this.subject = data.subject;
                this.body = data.body;
            } catch (e) {
                this.error = @js(__('ai.writer.errors.failed'));
            } finally {
                this.busy = false;
            }
        },

        mailto() {
            return `mailto:${config.email}?subject=${encodeURIComponent(this.subject)}&body=${encodeURIComponent(this.body)}`;
        },

        async copy() {
            await navigator.clipboard.writeText(this.body);
            this.copied = true;
            setTimeout(() => (this.copied = false), 2000);
        },
    };
}
</script>
@endonce
