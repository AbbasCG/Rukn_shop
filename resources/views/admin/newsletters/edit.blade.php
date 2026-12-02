@extends('layouts.admin', ['title' => __('newsletter.admin.title')])

@section('content')
@php
    $languages = ['nl' => 'Nederlands', 'en' => 'English', 'ar' => 'العربية'];
    $editable = ! $newsletter->exists || $newsletter->isDraft();
    $chosen = array_map('intval', old('product_ids', $newsletter->product_ids ?? []));
    $subjects = [];
    $bodies = [];
    foreach (array_keys($languages) as $code) {
        $subjects[$code] = (string) old('subject.' . $code, $newsletter->subject[$code] ?? '');
        $bodies[$code] = (string) old('body.' . $code, $newsletter->body[$code] ?? '');
    }
    $firstTab = collect(array_keys($languages))->first(fn ($code) => $errors->has('subject.' . $code) || $errors->has('body.' . $code)) ?? 'nl';
    $activeSubscribers = \App\Models\NewsletterSubscriber::active()->count();
    $statusPill = ['draft' => 'pill-neutral', 'sending' => 'pill-warning', 'sent' => 'pill-success'];
@endphp
<div class="admin-page"
     x-data="{
        tab: @js($firstTab),
        subject: @js($subjects),
        body: @js($bodies),
        chosen: @js(array_map('strval', $chosen)),
        names: @js($products->pluck('name', 'id')),
        filter: '',
        paragraphs() {
            return (this.body[this.tab] || '').trim().split(/(?:\r\n|\r|\n){2,}/).filter((p) => p.trim() !== '');
        },
        matches(name) { return name.toLowerCase().includes(this.filter.trim().toLowerCase()); },
        aiOpen: false,
        aiBrief: '',
        aiBusy: false,
        aiNote: '',
        aiFailed: false,
        async aiWrite() {
            if (this.aiBrief.trim().length < 3) return;
            this.aiBusy = true;
            this.aiNote = '';
            try {
                const response = await fetch(@js(r('admin.newsletters.ai-write')), {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': @js(csrf_token()), 'Content-Type': 'application/json', Accept: 'application/json' },
                    body: JSON.stringify({ brief: this.aiBrief, products: this.chosen.map(Number) }),
                });
                const data = await response.json().catch(() => ({}));
                this.aiFailed = ! response.ok;
                if (response.ok) {
                    Object.keys(this.subject).forEach((code) => {
                        if (data[code]) { this.subject[code] = data[code].subject; this.body[code] = data[code].body; }
                    });
                    this.aiNote = @js(__('ai_tools.newsletter.done'));
                    this.aiOpen = false;
                } else {
                    this.aiNote = data.message || Object.values(data.errors || {})[0]?.[0] || @js(__('ai.writer.errors.failed'));
                }
            } catch (e) {
                this.aiFailed = true;
                this.aiNote = @js(__('ai.writer.errors.failed'));
            } finally {
                this.aiBusy = false;
            }
        },
     }">

    <div class="admin-header">
        <div>
            <a href="{{ r('admin.newsletters.index') }}" class="inline-flex items-center gap-1.5 text-sm text-primary-800/60 transition hover:text-primary-800">
                @include('admin.partials.icon', ['name' => 'arrow-left', 'class' => 'h-4 w-4 rtl:rotate-180'])
                {{ __('newsletter.admin.title') }}
            </a>
            <h1 class="admin-title mt-2 flex flex-wrap items-center gap-3">
                {{ $newsletter->exists ? __('newsletter.admin.edit_title') : __('newsletter.admin.new') }}
                @if ($newsletter->exists)
                    <span class="pill {{ $statusPill[$newsletter->status] ?? 'pill-neutral' }} font-sans">{{ __('newsletter.admin.statuses.' . $newsletter->status) }}</span>
                @endif
            </h1>
            <p class="admin-subtitle max-w-2xl">{{ __('newsletter.admin.languages_hint') }}</p>
        </div>
    </div>

    @unless ($editable)
        <div class="flex items-center gap-3 rounded-2xl border border-emerald-200 bg-emerald-50/60 px-4 py-3 text-sm text-emerald-800">
            @include('admin.partials.icon', ['name' => 'lock', 'class' => 'h-4 w-4 shrink-0'])
            {{ __('admin_people.newsletters.locked') }}
        </div>
    @endunless

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        {{-- Editor --}}
        <form id="newsletter-form" method="POST" action="{{ $newsletter->exists ? r('admin.newsletters.update', $newsletter) : r('admin.newsletters.store') }}" class="space-y-6 lg:col-span-7">
            @csrf
            @if ($newsletter->exists) @method('PUT') @endif
            <fieldset @disabled(! $editable) class="space-y-6">
                <section class="admin-card">
                    <div class="admin-card-header">
                        <h2 class="admin-card-title">{{ __('admin_people.newsletters.content') }}</h2>
                        <div class="segmented" role="tablist">
                            @foreach ($languages as $code => $language)
                                <button type="button" role="tab" :aria-selected="tab === @js($code)" :class="{ 'is-active': tab === @js($code) }"
                                        @click="tab = @js($code)" class="inline-flex items-center gap-1.5 {{ $firstTab === $code ? 'is-active' : '' }}">
                                    <span lang="{{ $code }}">{{ strtoupper($code) }}</span>
                                    @if ($errors->has('subject.' . $code) || $errors->has('body.' . $code))
                                        <span class="h-1.5 w-1.5 rounded-full bg-red-500" aria-hidden="true"></span>
                                    @else
                                        <span class="h-1.5 w-1.5 rounded-full" :class="subject[@js($code)].trim() ? 'bg-emerald-500' : 'bg-primary-800/15'"
                                              :title="subject[@js($code)].trim() ? @js(__('admin_people.newsletters.filled')) : ''" aria-hidden="true"></span>
                                    @endif
                                </button>
                            @endforeach
                        </div>
                    </div>

                    @if ($editable && \App\Support\Ai\Ai::enabled())
                        <div class="border-b border-primary-800/[0.06] px-5 py-3 sm:px-6">
                            <button type="button" @click="aiOpen = ! aiOpen" :aria-expanded="aiOpen"
                                    class="inline-flex items-center gap-1.5 rounded-xl bg-gradient-to-br from-accent-400 to-oud-500 px-3 py-1.5 text-sm font-semibold text-white">
                                @include('admin.partials.icon', ['name' => 'sparkles', 'class' => 'h-4 w-4'])
                                {{ __('ai_tools.newsletter.button') }}
                            </button>
                            <div x-show="aiOpen" x-cloak class="mt-3 space-y-2">
                                <label for="ai-brief" class="admin-label">{{ __('ai_tools.newsletter.brief') }}</label>
                                <textarea id="ai-brief" x-model="aiBrief" rows="3" maxlength="2000" class="admin-input text-sm"
                                          placeholder="{{ __('ai_tools.newsletter.brief_placeholder') }}"></textarea>
                                <p class="admin-help">{{ __('ai_tools.newsletter.help') }}</p>
                                <button type="button" @click="aiWrite()" :disabled="aiBusy || aiBrief.trim().length < 3" class="btn-primary btn-sm disabled:opacity-60">
                                    <span x-text="aiBusy ? @js(__('ai.writer.writing')) : @js(__('ai_tools.newsletter.write'))">{{ __('ai_tools.newsletter.write') }}</span>
                                </button>
                            </div>
                            <p x-show="aiNote" x-text="aiNote" x-cloak class="mt-2 rounded-xl px-3 py-2 text-xs" :class="aiFailed ? 'bg-red-50 text-red-700' : 'bg-emerald-50 text-emerald-800'"></p>
                        </div>
                    @endif

                    @foreach ($languages as $code => $language)
                        <div class="admin-card-body space-y-5" x-show="tab === @js($code)" role="tabpanel" @if($firstTab !== $code) style="display: none" @endif>
                            <div class="flex items-center justify-between gap-3">
                                <p class="text-sm font-semibold text-primary-800" lang="{{ $code }}">{{ $language }}</p>
                                @if ($code !== 'nl')
                                    <p class="text-xs text-primary-800/45" x-show="! subject[@js($code)].trim()">{{ __('admin_people.newsletters.language_empty') }}</p>
                                @endif
                            </div>
                            <div>
                                <div class="flex items-end justify-between gap-2">
                                    <label for="subject-{{ $code }}" class="admin-label">{{ __('newsletter.admin.subject') }}</label>
                                    <span class="mb-1.5 text-[11px] tabular-nums text-primary-800/40" x-text="subject[@js($code)].length + ' / 150'"></span>
                                </div>
                                <input id="subject-{{ $code }}" type="text" name="subject[{{ $code }}]" maxlength="150" x-model="subject[@js($code)]"
                                       value="{{ $subjects[$code] }}" dir="{{ $code === 'ar' ? 'rtl' : 'ltr' }}" lang="{{ $code }}" class="admin-input disabled:bg-sand-50">
                                @error('subject.' . $code)<p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="body-{{ $code }}" class="admin-label">{{ __('newsletter.admin.body') }}</label>
                                <textarea id="body-{{ $code }}" name="body[{{ $code }}]" rows="12" maxlength="10000" x-model="body[@js($code)]"
                                          dir="{{ $code === 'ar' ? 'rtl' : 'ltr' }}" lang="{{ $code }}" class="admin-input leading-relaxed disabled:bg-sand-50">{{ $bodies[$code] }}</textarea>
                                <p class="admin-help text-end tabular-nums" x-text="body[@js($code)].length + ' / 10000'"></p>
                                @error('body.' . $code)<p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>@enderror
                            </div>
                        </div>
                    @endforeach
                </section>

                <section class="admin-card">
                    <div class="admin-card-header">
                        <div>
                            <h2 class="admin-card-title">{{ __('newsletter.admin.products') }}</h2>
                            <p class="admin-help mt-0.5">{{ __('newsletter.admin.products_hint') }}</p>
                        </div>
                        <span class="pill" :class="chosen.length >= 6 ? 'pill-warning' : 'pill-neutral'"
                              x-text="@js(__('admin_people.newsletters.products_selected', ['count' => '__C__'])).replace('__C__', chosen.length)">{{ __('admin_people.newsletters.products_selected', ['count' => count($chosen)]) }}</span>
                    </div>
                    <div class="admin-card-body space-y-3">
                        @if ($products->count() > 8)
                            <div class="relative">
                                <span class="pointer-events-none absolute inset-y-0 start-3 flex items-center text-primary-800/40">
                                    @include('admin.partials.icon', ['name' => 'search', 'class' => 'h-4 w-4'])
                                </span>
                                <input type="search" x-model="filter" placeholder="{{ __('admin_people.newsletters.products_search') }}"
                                       aria-label="{{ __('admin_people.newsletters.products_search') }}" class="admin-input ps-9">
                            </div>
                        @endif
                        <div class="grid max-h-80 grid-cols-1 gap-2 overflow-y-auto pe-1 sm:grid-cols-2">
                            @foreach ($products as $product)
                                <label class="flex cursor-pointer items-center gap-2.5 rounded-xl border px-3 py-2 text-sm text-primary-800 transition hover:border-primary-800/25"
                                       :class="chosen.includes('{{ $product->id }}') ? 'border-accent-400/60 bg-accent-50/40' : 'border-primary-800/10'"
                                       x-show="matches(@js($product->name))">
                                    <input type="checkbox" name="product_ids[]" value="{{ $product->id }}" x-model="chosen"
                                           @checked(in_array($product->id, $chosen, true))
                                           :disabled="! chosen.includes('{{ $product->id }}') && chosen.length >= 6"
                                           class="h-4 w-4 rounded border-primary-800/25 text-accent-400 focus:ring-accent-400/30 disabled:opacity-40">
                                    <bdi class="truncate">{{ $product->name }}</bdi>
                                </label>
                            @endforeach
                        </div>
                        @error('product_ids')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>
                </section>
            </fieldset>
        </form>

        {{-- Actions + preview --}}
        <aside class="space-y-6 lg:col-span-5 lg:sticky lg:top-24 lg:self-start">
            <section class="admin-card">
                <div class="admin-card-header">
                    <h2 class="admin-card-title">{{ __('admin_people.newsletters.actions') }}</h2>
                    <span class="text-xs text-primary-800/55">{{ trans_choice('admin_people.newsletters.recipients', $activeSubscribers, ['count' => $activeSubscribers]) }}</span>
                </div>
                <div class="admin-card-body space-y-3">
                    @if ($editable)
                        <button type="submit" form="newsletter-form" class="btn-primary btn-sm w-full">
                            @include('admin.partials.icon', ['name' => 'check', 'class' => 'h-4 w-4'])
                            {{ __('newsletter.admin.save') }}
                        </button>
                    @endif

                    @if ($newsletter->exists)
                        <form method="POST" action="{{ r('admin.newsletters.test', $newsletter) }}">
                            @csrf
                            <button type="submit" class="btn-ghost btn-sm w-full border border-primary-800/10">
                                @include('admin.partials.icon', ['name' => 'envelope', 'class' => 'h-4 w-4'])
                                {{ __('newsletter.admin.send_test') }}
                            </button>
                        </form>

                        @if ($newsletter->isDraft())
                            <form method="POST" action="{{ r('admin.newsletters.send', $newsletter) }}"
                                  onsubmit="return confirm(@js(__('newsletter.admin.send_confirm', ['count' => $activeSubscribers])))">
                                @csrf
                                <button type="submit" class="btn-accent btn-sm w-full">
                                    @include('admin.partials.icon', ['name' => 'paper-airplane', 'class' => 'h-4 w-4 rtl:-scale-x-100'])
                                    {{ __('newsletter.admin.send', ['count' => $activeSubscribers]) }}
                                </button>
                            </form>
                            <form method="POST" action="{{ r('admin.newsletters.destroy', $newsletter) }}" onsubmit="return confirm(@js(__('newsletter.admin.delete_confirm')))" class="border-t border-primary-800/[0.06] pt-3">
                                @csrf @method('DELETE')
                                <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg px-2 py-1 text-sm text-red-600 transition hover:bg-red-50">
                                    @include('admin.partials.icon', ['name' => 'trash', 'class' => 'h-4 w-4'])
                                    {{ __('newsletter.admin.delete') }}
                                </button>
                            </form>
                        @else
                            @php $percent = $newsletter->recipients ? min(100, round($newsletter->sent_count / $newsletter->recipients * 100)) : 0; @endphp
                            <div class="rounded-xl bg-sand-50 p-3">
                                <div class="flex items-center justify-between text-xs text-primary-800/65">
                                    <span>{{ __('newsletter.admin.statuses.' . $newsletter->status) }}: {{ $newsletter->sent_count }} / {{ $newsletter->recipients }}</span>
                                    <span class="tabular-nums">{{ $percent }}%</span>
                                </div>
                                <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-sand-200" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $percent }}">
                                    <div class="h-full rounded-full {{ $newsletter->status === 'sent' ? 'bg-emerald-500' : 'bg-amber-500' }}" style="width: {{ $percent }}%"></div>
                                </div>
                                @if ($newsletter->finished_at)
                                    <p class="mt-2 text-xs text-primary-800/50">{{ $newsletter->finished_at->translatedFormat('j M Y H:i') }}</p>
                                @endif
                            </div>
                        @endif
                    @endif
                </div>
            </section>

            {{-- Email preview, styled like resources/views/emails/newsletter/newsletter.blade.php --}}
            <section>
                <div class="mb-2 flex items-center justify-between gap-2">
                    <h2 class="text-sm font-semibold text-primary-800">{{ __('admin_people.newsletters.preview') }}</h2>
                    <span class="pill pill-neutral" x-text="tab.toUpperCase()">{{ strtoupper($firstTab) }}</span>
                </div>
                <div class="rounded-2xl p-4 sm:p-5" style="background:#F9F6F0;">
                    <div class="overflow-hidden rounded-2xl bg-white shadow-soft" :dir="tab === 'ar' ? 'rtl' : 'ltr'" :lang="tab"
                         :style="tab === 'ar' ? 'font-family: Tahoma, \'Segoe UI\', Arial, sans-serif' : 'font-family: -apple-system, \'Segoe UI\', Helvetica, Arial, sans-serif'"
                         style="color:#1F1D20;">
                        <div class="px-6 py-4" style="background:#1F1D20;">
                            <span class="text-xl font-bold" style="color:#FDFBF8;" x-text="tab === 'ar' ? 'ركن' : 'Rukn'">Rukn</span>
                        </div>
                        <div class="px-6 pb-2 pt-6">
                            <p class="mb-3 text-lg font-bold break-words" x-text="subject[tab].trim() || @js(__('admin_people.newsletters.preview_subject'))"
                               :class="subject[tab].trim() ? '' : 'opacity-40'"></p>
                            <template x-for="(paragraph, index) in paragraphs()" :key="index">
                                <p class="mb-3 whitespace-pre-line break-words text-[15px] leading-7" x-text="paragraph"></p>
                            </template>
                            <p x-show="paragraphs().length === 0" class="mb-3 text-[15px] leading-7 opacity-40">{{ __('admin_people.newsletters.preview_body') }}</p>
                        </div>
                        <div x-show="chosen.length" class="grid grid-cols-2 gap-3 px-6 pt-2">
                            <template x-for="id in chosen" :key="id">
                                <div>
                                    <div class="aspect-[4/5] rounded-lg" style="background:#F9F6F0;"></div>
                                    <p class="mt-2 truncate text-sm font-bold" dir="auto" x-text="names[id] || ''"></p>
                                    <p class="mt-1 h-2.5 w-12 rounded" style="background:#EDE8DD;"></p>
                                </div>
                            </template>
                        </div>
                        <div class="px-6 pt-6">
                            <span class="inline-block rounded-[10px] px-6 py-3 text-sm font-bold text-white" style="background:#1F1D20;">{{ __('newsletter.email.shop_button') }}</span>
                        </div>
                        <p class="px-6 py-6 text-xs leading-relaxed" style="color:#6B5F4E;">
                            {{ __('newsletter.email.why') }} <span class="underline">{{ __('newsletter.email.unsubscribe') }}</span>
                        </p>
                    </div>
                </div>
                <p class="admin-help">{{ __('admin_people.newsletters.preview_hint') }}</p>
            </section>
        </aside>
    </div>
</div>
@endsection
