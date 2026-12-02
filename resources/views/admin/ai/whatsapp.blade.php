@extends('layouts.admin', ['title' => __('ai_tools.hub.tool_whatsapp')])

@section('content')
<div class="admin-page" x-data="whatsappDrafts(@js(['url' => r('admin.ai.whatsapp.draft'), 'token' => csrf_token(), 'failed' => __('ai.writer.errors.failed'), 'copied' => __('ai_tools.common.copied')]))">
    <div class="admin-header">
        <div>
            @if (auth()->user()->isAdmin())
                <a href="{{ r('admin.ai.index') }}" class="inline-flex items-center gap-1.5 text-sm text-primary-800/60 transition hover:text-primary-800">
                    @include('admin.partials.icon', ['name' => 'arrow-left', 'class' => 'h-4 w-4 rtl:rotate-180'])
                    {{ __('ai_tools.hub.title') }}
                </a>
            @endif
            <h1 class="admin-title mt-2">{{ __('ai_tools.hub.tool_whatsapp') }}</h1>
            <p class="admin-subtitle max-w-2xl">{{ __('ai_tools.whatsapp.subtitle') }}</p>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <form @submit.prevent="draft()" class="admin-card">
            <div class="admin-card-body space-y-4">
                <div>
                    <label for="wa-message" class="admin-label">{{ __('ai_tools.whatsapp.message') }}</label>
                    <textarea id="wa-message" x-model="message" rows="8" maxlength="3000" dir="auto" class="admin-input" placeholder="{{ __('ai_tools.whatsapp.message_placeholder') }}"></textarea>
                </div>
                <div>
                    <label for="wa-order" class="admin-label">{{ __('ai_tools.whatsapp.order') }}</label>
                    <input id="wa-order" x-model="order" type="text" maxlength="20" inputmode="numeric" class="admin-input max-w-[12rem]" placeholder="1042" dir="ltr">
                    <p class="admin-help">{{ __('ai_tools.whatsapp.order_help') }}</p>
                </div>
                <button type="submit" :disabled="busy || message.trim().length < 2" class="btn-primary btn-sm disabled:opacity-60">
                    @include('admin.partials.icon', ['name' => 'sparkles', 'class' => 'h-4 w-4'])
                    <span x-text="busy ? @js(__('ai.writer.writing')) : @js(__('ai_tools.whatsapp.button'))">{{ __('ai_tools.whatsapp.button') }}</span>
                </button>
                <p x-show="error" x-text="error" x-cloak class="rounded-xl bg-red-50 px-3 py-2 text-sm text-red-700"></p>
            </div>
        </form>

        <section class="admin-card" x-show="reply" x-cloak>
            <div class="admin-card-header">
                <h2 class="admin-card-title">{{ __('ai_tools.whatsapp.draft') }}</h2>
                <button type="button" @click="copy()" class="btn-ghost btn-sm border border-primary-800/10">
                    @include('admin.partials.icon', ['name' => 'clipboard', 'class' => 'h-4 w-4'])
                    <span x-text="copiedNote || @js(__('ai_tools.social.copy'))"></span>
                </button>
            </div>
            <div class="admin-card-body space-y-3">
                <textarea x-model="reply" rows="10" dir="auto" class="admin-input leading-relaxed" aria-label="{{ __('ai_tools.whatsapp.draft') }}"></textarea>
                <p x-show="orderFound" class="text-xs text-emerald-700" x-text="@js(__('ai_tools.whatsapp.order_used', ['number' => '__N__'])).replace('__N__', orderFound)"></p>
                <p x-show="toCheck" class="rounded-xl bg-amber-50 px-3 py-2 text-sm text-amber-900"><strong>{{ __('ai_tools.whatsapp.to_check') }}:</strong> <span x-text="toCheck"></span></p>
                <p class="admin-help">{{ __('ai_tools.whatsapp.review_note') }}</p>
            </div>
        </section>
    </div>
</div>

<script>
function whatsappDrafts(config) {
    return {
        message: '', order: '', reply: '', toCheck: '', orderFound: null, busy: false, error: '', copiedNote: '',
        async draft() {
            this.busy = true;
            this.error = '';
            try {
                const response = await fetch(config.url, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': config.token, 'Content-Type': 'application/json', Accept: 'application/json' },
                    body: JSON.stringify({ message: this.message, order: this.order || null }),
                });
                const data = await response.json().catch(() => ({}));
                if (! response.ok) {
                    this.error = data.message || Object.values(data.errors || {})[0]?.[0] || config.failed;
                    return;
                }
                this.reply = data.reply;
                this.toCheck = data.to_check;
                this.orderFound = data.order;
            } catch (e) {
                this.error = config.failed;
            } finally {
                this.busy = false;
            }
        },
        async copy() {
            await navigator.clipboard.writeText(this.reply);
            this.copiedNote = config.copied;
            setTimeout(() => this.copiedNote = '', 2000);
        },
    };
}
</script>
@endsection
