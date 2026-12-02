@extends('layouts.admin', ['title' => __('ai_tools.hub.tool_ask')])

@section('content')
@php
    $examples = trans('ai_tools.ask.examples');
@endphp
<div class="admin-page" x-data="askData(@js(['url' => r('admin.ai.ask.answer'), 'token' => csrf_token(), 'failed' => __('ai.writer.errors.failed')]))">
    <div class="admin-header">
        <div>
            @if (auth()->user()->isAdmin())
                <a href="{{ r('admin.ai.index') }}" class="inline-flex items-center gap-1.5 text-sm text-primary-800/60 transition hover:text-primary-800">
                    @include('admin.partials.icon', ['name' => 'arrow-left', 'class' => 'h-4 w-4 rtl:rotate-180'])
                    {{ __('ai_tools.hub.title') }}
                </a>
            @endif
            <h1 class="admin-title mt-2">{{ __('ai_tools.hub.tool_ask') }}</h1>
            <p class="admin-subtitle max-w-2xl">{{ __('ai_tools.ask.subtitle') }}</p>
        </div>
    </div>

    <form @submit.prevent="ask()" class="admin-card">
        <div class="admin-card-body space-y-3">
            <label for="ask-question" class="admin-label">{{ __('ai_tools.ask.question') }}</label>
            <div class="flex flex-col gap-2 sm:flex-row">
                <input id="ask-question" x-model="question" type="text" maxlength="500" class="admin-input flex-1" placeholder="{{ is_array($examples) ? $examples[0] : '' }}">
                <button type="submit" :disabled="busy || question.trim().length < 3" class="btn-primary btn-sm h-11 disabled:opacity-60">
                    @include('admin.partials.icon', ['name' => 'sparkles', 'class' => 'h-4 w-4'])
                    <span x-text="busy ? @js(__('ai_tools.ask.thinking')) : @js(__('ai_tools.ask.button'))">{{ __('ai_tools.ask.button') }}</span>
                </button>
            </div>
            @if (is_array($examples))
                <div class="flex flex-wrap gap-2">
                    @foreach ($examples as $example)
                        <button type="button" @click="question = @js($example); ask()" class="rounded-full bg-sand-100 px-3 py-1 text-xs text-primary-800/75 hover:bg-sand-200">{{ $example }}</button>
                    @endforeach
                </div>
            @endif
            <p x-show="error" x-text="error" x-cloak class="rounded-xl bg-red-50 px-3 py-2 text-sm text-red-700"></p>
        </div>
    </form>

    <template x-for="(item, index) in answers" :key="index">
        <section class="admin-card">
            <div class="admin-card-body space-y-3">
                <p class="text-sm font-semibold text-primary-800/60" dir="auto" x-text="item.question"></p>
                <p class="leading-relaxed text-primary-800" dir="auto" x-text="item.answer"></p>
                <div x-show="item.figures.length" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <template x-for="figure in item.figures" :key="figure.label">
                        <div class="stat-card">
                            <p class="stat-label" x-text="figure.label"></p>
                            <p class="stat-value text-xl" dir="auto" x-text="figure.value"></p>
                        </div>
                    </template>
                </div>
            </div>
        </section>
    </template>
    <p class="admin-help">{{ __('ai_tools.ask.privacy') }}</p>
</div>

<script>
function askData(config) {
    return {
        question: '', answers: [], busy: false, error: '',
        async ask() {
            if (this.busy || this.question.trim().length < 3) return;
            this.busy = true;
            this.error = '';
            const question = this.question.trim();
            try {
                const response = await fetch(config.url, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': config.token, 'Content-Type': 'application/json', Accept: 'application/json' },
                    body: JSON.stringify({ question }),
                });
                const data = await response.json().catch(() => ({}));
                if (! response.ok) {
                    this.error = data.message || Object.values(data.errors || {})[0]?.[0] || config.failed;
                    return;
                }
                this.answers.unshift({ question, answer: data.answer, figures: data.figures || [] });
                this.question = '';
            } catch (e) {
                this.error = config.failed;
            } finally {
                this.busy = false;
            }
        },
    };
}
</script>
@endsection
