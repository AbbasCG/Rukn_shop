@extends('layouts.admin', ['title' => __('ai_tools.blog.title')])

@section('content')
@php
    $languages = ['nl' => 'Nederlands', 'en' => 'English', 'ar' => 'العربية'];
    $values = [];
    foreach (['title', 'excerpt', 'body'] as $field) {
        foreach (array_keys($languages) as $code) {
            $values[$field][$code] = (string) old("$field.$code", ($post->{$field} ?? [])[$code] ?? '');
        }
    }
    $chosen = array_map('strval', old('product_ids', $post->product_ids ?? []));
@endphp
<div class="admin-page"
     x-data="postEditor(@js([
         'values' => $values,
         'slug' => (string) old('slug', $post->slug),
         'chosen' => $chosen,
         'url' => \App\Support\Ai\Ai::enabled() ? r('admin.posts.ai-write') : null,
         'token' => csrf_token(),
         'failed' => __('ai.writer.errors.failed'),
     ]))">
    <div class="admin-header">
        <div>
            <a href="{{ r('admin.posts.index') }}" class="inline-flex items-center gap-1.5 text-sm text-primary-800/60 transition hover:text-primary-800">
                @include('admin.partials.icon', ['name' => 'arrow-left', 'class' => 'h-4 w-4 rtl:rotate-180'])
                {{ __('ai_tools.blog.title') }}
            </a>
            <h1 class="admin-title mt-2">{{ $post->exists ? __('ai_tools.blog.edit') : __('ai_tools.blog.new') }}</h1>
        </div>
        @if ($post->exists)
            <a href="{{ r('blog.show', $post) }}" target="_blank" rel="noopener" class="btn-ghost btn-sm border border-primary-800/10">
                @include('admin.partials.icon', ['name' => 'eye', 'class' => 'h-4 w-4'])
                {{ __('ai_tools.blog.view') }}
            </a>
        @endif
    </div>

    @if (\App\Support\Ai\Ai::enabled())
        <section class="admin-card">
            <div class="admin-card-header">
                <div>
                    <h2 class="admin-card-title flex items-center gap-2">@include('admin.partials.icon', ['name' => 'sparkles', 'class' => 'h-4 w-4 text-accent-500']) {{ __('ai_tools.blog.ai_title') }}</h2>
                    <p class="admin-help mt-0.5">{{ __('ai_tools.blog.ai_help') }}</p>
                </div>
            </div>
            <div class="admin-card-body grid gap-3 md:grid-cols-[1fr_16rem_auto] md:items-end">
                <div>
                    <label for="ai-topic" class="admin-label">{{ __('ai_tools.blog.topic') }}</label>
                    <input id="ai-topic" x-model="topic" type="text" maxlength="500" class="admin-input" placeholder="{{ __('ai_tools.blog.topic_placeholder') }}">
                </div>
                <div>
                    <label for="ai-keywords" class="admin-label">{{ __('ai_tools.blog.keywords') }}</label>
                    <input id="ai-keywords" x-model="keywords" type="text" maxlength="300" class="admin-input" placeholder="{{ __('ai_tools.blog.keywords_placeholder') }}">
                </div>
                <button type="button" @click="write()" :disabled="busy || topic.trim().length < 3" class="btn-primary btn-sm h-11 disabled:opacity-60">
                    <span x-text="busy ? @js(__('ai.writer.writing')) : @js(__('ai_tools.blog.write'))">{{ __('ai_tools.blog.write') }}</span>
                </button>
                <p x-show="note" x-text="note" x-cloak class="rounded-xl px-3 py-2 text-sm md:col-span-3" :class="failed ? 'bg-red-50 text-red-700' : 'bg-emerald-50 text-emerald-800'"></p>
            </div>
        </section>
    @endif

    <form method="POST" action="{{ $post->exists ? r('admin.posts.update', $post) : r('admin.posts.store') }}" class="grid gap-6 lg:grid-cols-12">
        @csrf
        @if ($post->exists) @method('PUT') @endif

        <section class="admin-card lg:col-span-8">
            <div class="admin-card-header">
                <h2 class="admin-card-title">{{ __('ai_tools.blog.content') }}</h2>
                <div class="segmented" role="tablist">
                    @foreach ($languages as $code => $language)
                        <button type="button" role="tab" @click="tab = @js($code)" :class="{ 'is-active': tab === @js($code) }" class="{{ $loop->first ? 'is-active' : '' }}">
                            {{ strtoupper($code) }}
                            @if ($errors->has("title.$code") || $errors->has("body.$code"))<span class="ms-1 inline-block h-1.5 w-1.5 rounded-full bg-red-500"></span>@endif
                        </button>
                    @endforeach
                </div>
            </div>
            @foreach ($languages as $code => $language)
                <div class="admin-card-body space-y-4" x-show="tab === @js($code)" @unless($loop->first) x-cloak @endunless dir="{{ $code === 'ar' ? 'rtl' : 'ltr' }}" lang="{{ $code }}">
                    <p class="text-sm font-semibold text-primary-800">{{ $language }} @if ($code === 'nl')<span class="font-normal text-primary-800/50">· {{ __('ai_tools.blog.required') }}</span>@endif</p>
                    <div>
                        <label for="title-{{ $code }}" class="admin-label">{{ __('ai_tools.blog.field_title') }}</label>
                        <input id="title-{{ $code }}" name="title[{{ $code }}]" x-model="values.title.{{ $code }}" type="text" maxlength="150" class="admin-input">
                        @error("title.$code")<p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="excerpt-{{ $code }}" class="admin-label">{{ __('ai_tools.blog.field_excerpt') }}</label>
                        <textarea id="excerpt-{{ $code }}" name="excerpt[{{ $code }}]" x-model="values.excerpt.{{ $code }}" rows="2" maxlength="300" class="admin-input"></textarea>
                    </div>
                    <div>
                        <label for="body-{{ $code }}" class="admin-label">{{ __('ai_tools.blog.field_body') }}</label>
                        <textarea id="body-{{ $code }}" name="body[{{ $code }}]" x-model="values.body.{{ $code }}" rows="18" maxlength="20000" class="admin-input font-mono text-sm leading-relaxed"></textarea>
                        <p class="admin-help">{{ __('ai_tools.blog.format_help') }}</p>
                        @error("body.$code")<p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>
                </div>
            @endforeach
        </section>

        <aside class="space-y-6 lg:col-span-4">
            <section class="admin-card">
                <div class="admin-card-body space-y-4">
                    <div>
                        <label for="slug" class="admin-label">{{ __('ai_tools.blog.slug') }}</label>
                        <input id="slug" name="slug" x-model="slug" type="text" maxlength="120" class="admin-input" dir="ltr" placeholder="{{ __('ai_tools.blog.slug_placeholder') }}">
                        @error('slug')<p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <label class="flex items-center gap-2.5 text-sm text-primary-800">
                        <input type="hidden" name="published" value="0">
                        <input type="checkbox" name="published" value="1" @checked(old('published', $post->published_at !== null)) class="h-4 w-4 rounded border-primary-800/25 text-accent-400 focus:ring-accent-400/30">
                        {{ __('ai_tools.blog.publish') }}
                    </label>
                    <button type="submit" class="btn-accent btn-sm w-full">{{ __('ai_tools.blog.save') }}</button>
                </div>
            </section>

            <section class="admin-card">
                <div class="admin-card-header">
                    <h2 class="admin-card-title">{{ __('ai_tools.blog.products') }}</h2>
                    <span class="pill pill-neutral" x-text="chosen.length + ' / 4'"></span>
                </div>
                <div class="admin-card-body max-h-80 space-y-1.5 overflow-y-auto">
                    @foreach ($products as $product)
                        <label class="flex cursor-pointer items-center gap-2.5 rounded-lg px-2 py-1.5 text-sm text-primary-800 hover:bg-sand-50">
                            <input type="checkbox" name="product_ids[]" value="{{ $product->id }}" x-model="chosen"
                                   :disabled="! chosen.includes('{{ $product->id }}') && chosen.length >= 4"
                                   class="h-4 w-4 rounded border-primary-800/25 text-accent-400 focus:ring-accent-400/30 disabled:opacity-40">
                            <bdi class="truncate">{{ $product->name }}</bdi>
                        </label>
                    @endforeach
                </div>
            </section>

            @if ($post->exists)
                <button type="submit" form="delete-post" class="inline-flex items-center gap-1.5 rounded-lg px-2 py-1 text-sm text-red-600 hover:bg-red-50">
                    @include('admin.partials.icon', ['name' => 'trash', 'class' => 'h-4 w-4'])
                    {{ __('ai_tools.blog.delete') }}
                </button>
            @endif
        </aside>
    </form>
    @if ($post->exists)
        <form id="delete-post" method="POST" action="{{ r('admin.posts.destroy', $post) }}" onsubmit="return confirm(@js(__('ai_tools.blog.delete_confirm')))" class="hidden">
            @csrf @method('DELETE')
        </form>
    @endif
</div>

<script>
function postEditor(config) {
    return {
        tab: 'nl',
        values: config.values,
        slug: config.slug,
        chosen: config.chosen,
        topic: '',
        keywords: '',
        busy: false,
        note: '',
        failed: false,
        async write() {
            this.busy = true;
            this.note = '';
            try {
                const response = await fetch(config.url, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': config.token, 'Content-Type': 'application/json', Accept: 'application/json' },
                    body: JSON.stringify({ topic: this.topic, keywords: this.keywords }),
                });
                const data = await response.json().catch(() => ({}));
                this.failed = ! response.ok;
                if (response.ok) {
                    ['title', 'excerpt', 'body'].forEach((field) => Object.assign(this.values[field], data[field] || {}));
                    if (! this.slug && data.slug) this.slug = data.slug;
                    if (! this.chosen.length && data.product_ids) this.chosen = data.product_ids;
                }
                this.note = data.message || Object.values(data.errors || {})[0]?.[0] || config.failed;
            } catch (e) {
                this.failed = true;
                this.note = config.failed;
            } finally {
                this.busy = false;
            }
        },
    };
}
</script>
@endsection
