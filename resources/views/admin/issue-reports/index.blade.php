@extends('layouts.admin', ['title' => __('issue_reports.admin.title')])

@section('content')
@php($languages = ['nl' => 'Nederlands', 'en' => 'English', 'ar' => 'العربية'])
<div class="admin-page">
    <div class="admin-header">
        <div>
            <h1 class="admin-title">{{ __('issue_reports.admin.title') }}</h1>
            <p class="admin-subtitle">{{ __('issue_reports.admin.subtitle') }}</p>
        </div>

        <nav class="segmented" aria-label="{{ __('issue_reports.admin.title') }}">
            @foreach (\App\Http\Controllers\Admin\IssueReportController::FILTERS as $option)
                <a href="{{ r('admin.issue-reports.index', $option === 'open' ? [] : ['filter' => $option]) }}" @if ($filter === $option) aria-current="page" @endif class="inline-flex items-center gap-1.5">
                    {{ __('issue_reports.admin.filters.' . $option) }}
                    @if (isset($counts[$option]) && $counts[$option] > 0)
                        <span class="inline-flex h-5 min-w-5 items-center justify-center rounded-full {{ $option === 'unread' ? 'bg-accent-400 text-white' : 'bg-primary-800/10 text-primary-800' }} px-1.5 text-xs font-bold">{{ $counts[$option] }}</span>
                    @endif
                </a>
            @endforeach
        </nav>
    </div>

    {{-- Who sees the button --}}
    <section class="admin-card" x-data="{ audience: @js($audience) }">
        <form method="POST" action="{{ r('admin.issue-reports.settings') }}">
            @csrf
            @method('PUT')
            <div class="admin-card-header">
                <div>
                    <h2 class="admin-card-title">{{ __('issue_reports.admin.settings_title') }}</h2>
                    <p class="admin-help mt-0.5">{{ __('issue_reports.admin.settings_help') }}</p>
                </div>
                <button type="submit" class="btn-accent btn-sm !h-9 !px-4">{{ __('issue_reports.admin.save') }}</button>
            </div>
            <div class="admin-card-body space-y-4">
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
                    @foreach (\App\Support\IssueReporting::AUDIENCES as $option)
                        <label class="relative flex cursor-pointer flex-col gap-1 rounded-2xl border p-4 transition hover:border-primary-800/25"
                               :class="audience === @js($option) ? 'border-accent-400 bg-accent-50/50 ring-4 ring-accent-400/10' : 'border-primary-800/10 bg-white'">
                            <input type="radio" name="audience" value="{{ $option }}" x-model="audience" class="sr-only" @checked($audience === $option)>
                            <span class="flex items-center justify-between gap-2 text-sm font-semibold text-primary-800">
                                {{ __('issue_reports.admin.audiences.' . $option) }}
                                <span class="flex h-5 w-5 items-center justify-center rounded-full border"
                                      :class="audience === @js($option) ? 'border-accent-400 bg-accent-400 text-white' : 'border-primary-800/20'">
                                    <span x-show="audience === @js($option)" @if ($audience !== $option) style="display: none" @endif>
                                        @include('admin.partials.icon', ['name' => 'check', 'class' => 'h-3 w-3'])
                                    </span>
                                </span>
                            </span>
                            <span class="text-xs leading-relaxed text-primary-800/60">{{ __('issue_reports.admin.audiences_help.' . $option) }}</span>
                        </label>
                    @endforeach
                </div>
                @error('audience')<p class="text-sm text-red-600">{{ $message }}</p>@enderror

                <div class="rounded-2xl bg-sand-50 px-4 py-3 text-sm">
                    <p class="font-medium text-primary-800">{{ __('issue_reports.admin.people_title') }}</p>
                    @if ($switchedOn->isEmpty())
                        <p class="mt-1 text-xs text-primary-800/60">{{ __('issue_reports.admin.people_none') }}</p>
                    @else
                        <ul class="mt-2 flex flex-wrap gap-2">
                            @foreach ($switchedOn as $person)
                                <li>
                                    <a href="{{ r('admin.users.edit', ['user' => $person]) }}" class="inline-flex items-center gap-1.5 rounded-full border border-primary-800/10 bg-white px-3 py-1 text-xs text-primary-800 transition hover:border-accent-400"
                                       title="{{ __('issue_reports.admin.people_edit') }}">
                                        <bdi class="font-medium">{{ $person->name }}</bdi>
                                        <span class="text-primary-800/50" dir="ltr">{{ $person->email }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
        </form>
    </section>

    @if ($reports->count() > 0)
        <div x-data="{ open: {{ (int) $reports->first()->id }}, wide: window.matchMedia('(min-width: 1024px)').matches }"
             x-init="if (!wide) open = null; window.matchMedia('(min-width: 1024px)').addEventListener('change', e => wide = e.matches)"
             class="grid items-start gap-4 lg:grid-cols-[minmax(0,22rem)_minmax(0,1fr)]">

            <ul class="admin-card divide-y divide-primary-800/[0.06] overflow-hidden" aria-label="{{ __('issue_reports.admin.title') }}">
                @foreach ($reports as $report)
                    <li>
                        <button type="button" @click="open = (open === {{ $report->id }} && !wide) ? null : {{ $report->id }}; if (!wide && open) $nextTick(() => document.getElementById('report-{{ $report->id }}').scrollIntoView({ behavior: 'smooth', block: 'start' }))"
                                :aria-expanded="(open === {{ $report->id }}).toString()"
                                aria-controls="report-{{ $report->id }}"
                                class="flex w-full items-start gap-3 border-s-[3px] border-transparent px-4 py-3.5 text-start transition hover:bg-sand-50"
                                :class="open === {{ $report->id }} && 'bg-sand-50 lg:border-accent-400'">
                            @if ($report->screenshot_path)
                                <img src="{{ r('admin.issue-reports.screenshot', ['report' => $report]) }}" alt="" loading="lazy"
                                     class="h-12 w-16 shrink-0 rounded-lg border border-primary-800/10 bg-sand-100 object-cover object-top">
                            @else
                                <span class="flex h-12 w-16 shrink-0 items-center justify-center rounded-lg bg-sand-100 text-primary-800/40">
                                    @include('admin.partials.icon', ['name' => 'exclamation-triangle', 'class' => 'h-5 w-5'])
                                </span>
                            @endif
                            <span class="min-w-0 flex-1">
                                <span class="flex items-baseline justify-between gap-2">
                                    <bdi class="truncate text-sm {{ $report->read_at ? 'text-primary-800/70' : 'font-semibold text-primary-800' }}">{{ $report->reporterName() ?? $report->reporterEmail() ?? __('issue_reports.admin.guest') }}</bdi>
                                    <time class="shrink-0 text-xs text-primary-800/40" datetime="{{ $report->created_at->toIso8601String() }}">{{ $report->created_at->copy()->locale(app()->getLocale())->isoFormat('D MMM') }}</time>
                                </span>
                                <span class="block truncate text-sm {{ $report->read_at ? 'text-primary-800/60' : 'font-medium text-primary-800' }}" dir="auto">{{ \Illuminate\Support\Str::limit($report->description, 80) }}</span>
                                <span class="mt-0.5 flex items-center gap-1.5 text-xs text-primary-800/45">
                                    @unless ($report->read_at)<span class="h-1.5 w-1.5 rounded-full bg-accent-400" aria-hidden="true"></span><span class="sr-only">{{ __('issue_reports.admin.unread_badge') }}</span>@endunless
                                    @if ($report->resolved_at)<span class="pill pill-success !py-0">{{ __('issue_reports.admin.resolved_badge') }}</span>@endif
                                    @if ($report->ai_priority === 'high')<span class="pill pill-danger !py-0">{{ __('ai_tools.issues.priorities.high') }}</span>@endif
                                    <span class="truncate" dir="ltr">{{ parse_url($report->page_url, PHP_URL_PATH) ?: '/' }}</span>
                                </span>
                            </span>
                        </button>
                    </li>
                @endforeach
            </ul>

            <div class="min-w-0 lg:sticky lg:top-24">
                @foreach ($reports as $report)
                    @php($email = $report->reporterEmail())
                    <article id="report-{{ $report->id }}" x-show="open === {{ $report->id }}" @unless ($loop->first) x-cloak @endunless
                             class="admin-card scroll-mt-24">
                        <header class="admin-card-header items-start">
                            <div class="min-w-0 space-y-1">
                                <p class="flex flex-wrap items-center gap-2 text-sm text-primary-800/70">
                                    <bdi class="font-semibold text-primary-800">{{ $report->reporterName() ?? __('issue_reports.admin.guest') }}</bdi>
                                    @if ($email)
                                        <a href="mailto:{{ $email }}" class="break-all hover:text-accent-500" dir="ltr">{{ $email }}</a>
                                    @endif
                                    @if ($report->user)
                                        <span class="pill pill-neutral">{{ __('staff.roles.' . $report->user->role) }}</span>
                                    @endif
                                    @unless ($report->read_at)<span class="pill pill-accent">{{ __('issue_reports.admin.unread_badge') }}</span>@endunless
                                    @if ($report->resolved_at)<span class="pill pill-success">{{ __('issue_reports.admin.resolved_badge') }}</span>@endif
                                </p>
                            </div>
                        </header>

                        <div class="admin-card-body space-y-4">
                            <p class="whitespace-pre-line text-sm leading-relaxed text-primary-800" dir="auto">{{ $report->description }}</p>

                            @if ($aiSummary = \App\Support\Ai\Ai::text($report->ai_summary))
                                <div class="rounded-2xl bg-accent-50/50 p-4 text-sm ring-1 ring-accent-400/20">
                                    <p class="flex flex-wrap items-center gap-2 font-semibold text-primary-800">
                                        @include('admin.partials.icon', ['name' => 'sparkles', 'class' => 'h-4 w-4 text-accent-500'])
                                        {{ __('ai_tools.issues.title') }}
                                        @if ($report->ai_priority)
                                            <span class="pill {{ ['high' => 'pill-danger', 'medium' => 'pill-warning', 'low' => 'pill-neutral'][$report->ai_priority] ?? 'pill-neutral' }}">{{ __('ai_tools.issues.priorities.' . $report->ai_priority) }}</span>
                                        @endif
                                    </p>
                                    <p class="mt-2 text-primary-800/85">{{ $aiSummary }}</p>
                                    @if ($aiCause = \App\Support\Ai\Ai::text($report->ai_cause))
                                        <p class="mt-1.5 text-primary-800/65"><span class="font-medium">{{ __('ai_tools.issues.cause') }}:</span> {{ $aiCause }}</p>
                                    @endif
                                </div>
                            @endif

                            @if ($report->screenshot_path)
                                <a href="{{ r('admin.issue-reports.screenshot', ['report' => $report]) }}" target="_blank" rel="noopener"
                                   class="group block overflow-hidden rounded-2xl border border-primary-800/10 bg-sand-50" title="{{ __('issue_reports.admin.open_full') }}">
                                    <img src="{{ r('admin.issue-reports.screenshot', ['report' => $report]) }}" alt="{{ __('issue_reports.admin.title') }}" loading="lazy"
                                         class="block h-auto w-full transition group-hover:opacity-90">
                                </a>
                            @else
                                <p class="rounded-xl bg-sand-50 px-3 py-2 text-xs text-primary-800/60">{{ __('issue_reports.admin.no_screenshot') }}</p>
                            @endif
                        </div>

                        <dl class="grid grid-cols-1 gap-x-6 gap-y-1.5 border-t border-primary-800/[0.06] px-5 py-3 text-xs sm:grid-cols-2">
                            <div class="flex min-w-0 gap-1.5 sm:col-span-2">
                                <dt class="shrink-0 text-primary-800/50">{{ __('issue_reports.admin.page') }}</dt>
                                <dd class="min-w-0 truncate"><a href="{{ $report->page_url }}" target="_blank" rel="noopener" class="text-accent-600 hover:underline" dir="ltr">{{ $report->page_url }}</a></dd>
                            </div>
                            <div class="flex gap-1.5">
                                <dt class="text-primary-800/50">{{ __('issue_reports.admin.received') }}</dt>
                                <dd class="text-primary-800/80">{{ $report->created_at->copy()->locale(app()->getLocale())->isoFormat('D MMMM YYYY, HH:mm') }}</dd>
                            </div>
                            <div class="flex gap-1.5">
                                <dt class="text-primary-800/50">{{ __('issue_reports.admin.language') }}</dt>
                                <dd class="text-primary-800/80">{{ $languages[$report->locale] ?? '—' }}</dd>
                            </div>
                            <div class="flex gap-1.5">
                                <dt class="text-primary-800/50">{{ __('issue_reports.admin.screen') }}</dt>
                                <dd class="text-primary-800/80" dir="ltr">{{ $report->viewport ? str_replace('x', ' × ', $report->viewport) : '—' }}</dd>
                            </div>
                            <div class="flex min-w-0 gap-1.5 sm:col-span-2">
                                <dt class="shrink-0 text-primary-800/50">{{ __('issue_reports.admin.browser') }}</dt>
                                <dd class="min-w-0 truncate text-primary-800/80" dir="ltr" title="{{ $report->user_agent }}">{{ $report->user_agent ?: '—' }}</dd>
                            </div>
                        </dl>

                        <footer class="flex flex-wrap items-center gap-2 border-t border-primary-800/[0.06] px-5 py-3">
                            <form method="POST" action="{{ r('admin.issue-reports.update', ['report' => $report]) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="resolved" value="{{ $report->resolved_at ? 0 : 1 }}">
                                <button type="submit" class="{{ $report->resolved_at ? 'btn-ghost border border-primary-800/10' : 'btn-accent' }} btn-sm !h-9 !px-4">
                                    @include('admin.partials.icon', ['name' => 'check', 'class' => 'h-4 w-4'])
                                    {{ $report->resolved_at ? __('issue_reports.admin.reopen') : __('issue_reports.admin.resolve') }}
                                </button>
                            </form>

                            @if ($email)
                                <a href="mailto:{{ $email }}?subject={{ rawurlencode('Rukn') }}" class="btn-ghost btn-sm !h-9 !px-4 border border-primary-800/10">
                                    @include('admin.partials.icon', ['name' => 'envelope', 'class' => 'h-4 w-4'])
                                    {{ __('issue_reports.admin.reply') }}
                                </a>
                            @endif

                            <form method="POST" action="{{ r('admin.issue-reports.update', ['report' => $report]) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="read" value="{{ $report->read_at ? 0 : 1 }}">
                                <button type="submit" class="btn-ghost btn-sm !h-9 !px-4 border border-primary-800/10">
                                    {{ $report->read_at ? __('issue_reports.admin.mark_unread') : __('issue_reports.admin.mark_read') }}
                                </button>
                            </form>

                            <form method="POST" action="{{ r('admin.issue-reports.destroy', ['report' => $report]) }}"
                                  onsubmit="return confirm(@js(__('issue_reports.admin.delete_confirm')));" class="ms-auto">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="icon-btn-danger" title="{{ __('issue_reports.admin.delete') }}">
                                    <span class="sr-only">{{ __('issue_reports.admin.delete') }}</span>
                                    @include('admin.partials.icon', ['name' => 'trash', 'class' => 'h-4 w-4'])
                                </button>
                            </form>
                        </footer>
                    </article>
                @endforeach

                <div x-show="open === null" x-cloak class="admin-card empty-state hidden lg:flex">
                    @include('admin.partials.icon', ['name' => 'photo', 'class' => 'h-6 w-6'])
                    <p class="text-sm">{{ __('issue_reports.admin.select_prompt') }}</p>
                </div>
            </div>
        </div>

        @if ($reports->hasPages())
            <div>{{ $reports->links() }}</div>
        @endif
    @else
        <div class="admin-card empty-state">
            <span class="stat-icon">@include('admin.partials.icon', ['name' => 'photo', 'class' => 'h-5 w-5'])</span>
            <p class="text-sm">{{ __('issue_reports.admin.empty') }}</p>
        </div>
    @endif
</div>
@endsection
