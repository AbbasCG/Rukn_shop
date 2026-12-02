@extends('layouts.admin', ['title' => __('admin.contact_messages.title')])

@section('content')
@php($languages = ['nl' => 'Nederlands', 'en' => 'English', 'ar' => 'العربية'])
<div class="admin-page">
    <div class="admin-header">
        <div>
            <h1 class="admin-title">{{ __('admin.contact_messages.title') }}</h1>
            <p class="admin-subtitle">
                {{ __('admin.contact_messages.subtitle') }}
                <span class="mx-1 text-primary-800/30" aria-hidden="true">·</span>
                {{ trans_choice('admin_sales.messages.summary', $unreadCount, ['count' => $unreadCount]) }}
            </p>
        </div>

        <nav class="segmented" aria-label="{{ __('admin_sales.messages.list_label') }}">
            <a href="{{ r('admin.messages.index') }}" @if ($filter === 'all') aria-current="page" @endif>
                {{ __('admin.contact_messages.filter_all') }}
            </a>
            <a href="{{ r('admin.messages.index', ['filter' => 'unread']) }}" @if ($filter === 'unread') aria-current="page" @endif class="inline-flex items-center gap-1.5">
                {{ __('admin.contact_messages.filter_unread') }}
                @if ($unreadCount > 0)
                    <span class="inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-accent-400 px-1.5 text-xs font-bold text-white">{{ $unreadCount }}</span>
                @endif
            </a>
            @if ($urgentCount > 0 || $filter === "urgent")
                <a href="{{ r("admin.messages.index", ["filter" => "urgent"]) }}" @if ($filter === "urgent") aria-current="page" @endif class="inline-flex items-center gap-1.5">
                    {{ __("ai_tools.messages.urgent") }}
                    @if ($urgentCount > 0)
                        <span class="inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-red-500 px-1.5 text-xs font-bold text-white">{{ $urgentCount }}</span>
                    @endif
                </a>
            @endif
        </nav>
    </div>

    @if ($messages->count() > 0)
        {{-- Two panes on desktop (list + reader); on small screens each message opens in place. --}}
        <div x-data="{ open: {{ (int) $messages->first()->id }}, wide: window.matchMedia('(min-width: 1024px)').matches }"
             x-init="if (!wide) open = null; window.matchMedia('(min-width: 1024px)').addEventListener('change', e => wide = e.matches)"
             class="grid items-start gap-4 lg:grid-cols-[minmax(0,22rem)_minmax(0,1fr)]">

            <ul class="admin-card divide-y divide-primary-800/[0.06] overflow-hidden" aria-label="{{ __('admin_sales.messages.list_label') }}">
                @foreach ($messages as $message)
                    <li>
                        <button type="button" @click="open = (open === {{ $message->id }} && !wide) ? null : {{ $message->id }}; if (!wide && open) $nextTick(() => document.getElementById('message-{{ $message->id }}').scrollIntoView({ behavior: 'smooth', block: 'start' }))"
                                :aria-expanded="(open === {{ $message->id }}).toString()"
                                aria-controls="message-{{ $message->id }}"
                                class="flex w-full items-start gap-3 border-s-[3px] border-transparent px-4 py-3.5 text-start transition hover:bg-sand-50"
                                :class="open === {{ $message->id }} && 'bg-sand-50 lg:border-accent-400'">
                            <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full {{ $message->read_at ? 'bg-transparent' : 'bg-accent-400' }}">
                                @unless ($message->read_at)<span class="sr-only">{{ __('admin.contact_messages.unread_badge') }}</span>@endunless
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="flex items-baseline justify-between gap-2">
                                    <bdi class="truncate text-sm {{ $message->read_at ? 'text-primary-800/70' : 'font-semibold text-primary-800' }}">{{ $message->name }}</bdi>
                                    <time class="shrink-0 text-xs text-primary-800/40" datetime="{{ $message->created_at->toIso8601String() }}">{{ $message->created_at->copy()->locale(app()->getLocale())->isoFormat('D MMM') }}</time>
                                </span>
                                <span class="block truncate text-sm {{ $message->read_at ? 'text-primary-800/60' : 'font-medium text-primary-800' }}" dir="auto">{{ $message->subject ?: __('admin.contact_messages.no_subject') }}</span>
                                <span class="block truncate text-xs text-primary-800/40" dir="auto">{{ \Illuminate\Support\Str::limit($message->message, 90) }}</span>
                                @if ($message->ai_category)
                                    <span class="mt-1.5 flex flex-wrap gap-1">
                                        @if ($message->ai_priority === "urgent")<span class="pill pill-danger">{{ __("ai_tools.messages.priorities.urgent") }}</span>@endif
                                        <span class="pill pill-neutral">{{ __("ai_tools.messages.categories." . $message->ai_category) }}</span>
                                    </span>
                                @endif
                            </span>
                        </button>
                    </li>
                @endforeach
            </ul>

            {{-- Reader: the open message (inline on mobile, right pane on desktop) --}}
            <div class="min-w-0 lg:sticky lg:top-24">
                @foreach ($messages as $message)
                    <article id="message-{{ $message->id }}" x-show="open === {{ $message->id }}" @unless ($loop->first) x-cloak @endunless
                             class="admin-card scroll-mt-24">
                        <header class="admin-card-header items-start">
                            <div class="min-w-0 space-y-1">
                                <h2 class="admin-card-title text-lg" dir="auto">
                                    {{ $message->subject ?: __('admin.contact_messages.no_subject') }}
                                    @unless ($message->read_at)
                                        <span class="pill pill-accent ms-1 align-middle">{{ __('admin.contact_messages.unread_badge') }}</span>
                                    @endunless
                                </h2>
                                <p class="text-sm text-primary-800/70">
                                    <bdi class="font-medium text-primary-800">{{ $message->name }}</bdi>
                                    <span aria-hidden="true">·</span>
                                    <a href="mailto:{{ $message->email }}" class="break-all hover:text-accent-500">{{ $message->email }}</a>
                                    @if ($message->user_id)
                                        <span class="pill pill-gold ms-1">{{ __('admin.contact_messages.customer_account') }}</span>
                                    @endif
                                </p>
                            </div>
                        </header>

                        <dl class="flex flex-wrap gap-x-6 gap-y-1 border-b border-primary-800/[0.06] px-5 py-3 text-xs">
                            <div class="flex gap-1.5">
                                <dt class="text-primary-800/50">{{ __('admin_sales.messages.received') }}</dt>
                                <dd class="text-primary-800/80">{{ $message->created_at->copy()->locale(app()->getLocale())->isoFormat('D MMMM YYYY, HH:mm') }}</dd>
                            </div>
                            <div class="flex gap-1.5">
                                <dt class="text-primary-800/50">{{ __('admin_sales.messages.language') }}</dt>
                                <dd class="text-primary-800/80">{{ $languages[$message->locale] ?? '—' }}</dd>
                            </div>
                        </dl>

                        <div class="admin-card-body whitespace-pre-line text-sm leading-relaxed text-primary-800" dir="auto">{{ $message->message }}</div>

                        @if (\App\Support\Ai\ProductWriter::enabled())
                            @include('admin.messages.partials.ai-reply', ['message' => $message])
                        @endif

                        <footer class="flex flex-wrap items-center gap-2 border-t border-primary-800/[0.06] px-5 py-3">
                            <a href="mailto:{{ $message->email }}?subject={{ rawurlencode('Re: ' . ($message->subject ?: 'Rukn')) }}"
                               class="btn-accent btn-sm !h-9 !px-4">
                                @include('admin.partials.icon', ['name' => 'envelope', 'class' => 'h-4 w-4'])
                                {{ __('admin.contact_messages.reply') }}
                            </a>

                            <form method="POST" action="{{ r('admin.messages.update', ['message' => $message]) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="read" value="{{ $message->read_at ? 0 : 1 }}">
                                <button type="submit" class="btn-ghost btn-sm !h-9 !px-4 border border-primary-800/10">
                                    {{ $message->read_at ? __('admin.contact_messages.mark_unread') : __('admin.contact_messages.mark_read') }}
                                </button>
                            </form>

                            <form method="POST" action="{{ r('admin.messages.destroy', ['message' => $message]) }}"
                                  onsubmit="return confirm(@js(__('admin.contact_messages.delete_confirm')));" class="ms-auto">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="icon-btn-danger" title="{{ __('admin.contact_messages.delete') }}">
                                    <span class="sr-only">{{ __('admin.contact_messages.delete') }}</span>
                                    @include('admin.partials.icon', ['name' => 'trash', 'class' => 'h-4 w-4'])
                                </button>
                            </form>
                        </footer>
                    </article>
                @endforeach

                <div x-show="open === null" x-cloak class="admin-card empty-state hidden lg:flex">
                    @include('admin.partials.icon', ['name' => 'inbox', 'class' => 'h-6 w-6'])
                    <p class="text-sm">{{ __('admin_sales.messages.select_prompt') }}</p>
                </div>
            </div>
        </div>

        @if ($messages->hasPages())
            <div>{{ $messages->links() }}</div>
        @endif
    @else
        <div class="admin-card empty-state">
            <span class="stat-icon">@include('admin.partials.icon', ['name' => 'inbox', 'class' => 'h-5 w-5'])</span>
            <p class="text-sm">{{ $filter === 'unread' ? __('admin.contact_messages.empty_unread') : __('admin.contact_messages.empty') }}</p>
        </div>
    @endif
</div>
@endsection
