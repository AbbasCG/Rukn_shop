{{--
    "Report a problem" button (shop and admin layouts). Shown only to the
    people the owner chose (App\Support\IssueReporting). It is left out of the
    screenshot itself (data-issue-reporter).
--}}
@if (\App\Support\IssueReporting::allows(auth()->user()))
    @php($guest = ! auth()->check())
    <div data-issue-reporter
         x-data="issueReporter(@js([
             'url' => r('issue-reports.store'),
             'token' => csrf_token(),
             'guest' => $guest,
             'texts' => [
                 'sent' => __('issue_reports.widget.sent'),
                 'failed' => __('issue_reports.widget.failed'),
                 'tooMany' => __('issue_reports.widget.too_many'),
             ],
         ]))"
         @keydown.escape.window="close()">

        {{-- Floating button --}}
        <button type="button" @click="start()" :disabled="busy !== null"
                class="group fixed bottom-4 end-4 z-[60] inline-flex h-11 items-center gap-2 rounded-full bg-primary-800 px-3.5 text-sm font-medium text-white shadow-lift ring-1 ring-white/10 transition hover:bg-primary-900 focus:outline-none focus-visible:ring-4 focus-visible:ring-accent-400/40 disabled:cursor-wait sm:bottom-6 sm:end-6"
                title="{{ __('issue_reports.widget.button') }}">
            <svg x-show="busy !== 'capturing'" class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 0 1 5.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 0 0-1.134-.175 2.31 2.31 0 0 1-1.64-1.055l-.822-1.316a2.192 2.192 0 0 0-1.736-1.039 48.774 48.774 0 0 0-5.232 0 2.192 2.192 0 0 0-1.736 1.039l-.821 1.316Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 1 1-9 0 4.5 4.5 0 0 1 9 0Z"/></svg>
            <svg x-show="busy === 'capturing'" x-cloak class="h-5 w-5 shrink-0 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="2.5" class="opacity-25"/><path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/></svg>
            <span class="hidden sm:inline" x-text="busy === 'capturing' ? @js(__('issue_reports.widget.capturing')) : @js(__('issue_reports.widget.button'))">{{ __('issue_reports.widget.button') }}</span>
            <span class="sr-only sm:hidden">{{ __('issue_reports.widget.button') }}</span>
        </button>

        {{-- Dialog --}}
        <div x-show="open" x-cloak x-transition.opacity.duration.200ms
             class="fixed inset-0 z-[90] flex items-end justify-center bg-primary-900/60 p-0 backdrop-blur-sm sm:items-center sm:p-6"
             role="dialog" aria-modal="true" aria-labelledby="issue-reporter-title"
             @click.self="close()">
            <form @submit.prevent="send()"
                  class="flex max-h-[95vh] w-full max-w-4xl flex-col overflow-hidden rounded-t-3xl bg-white text-primary-800 shadow-lift sm:rounded-3xl">

                <header class="flex items-start justify-between gap-4 border-b border-primary-800/[0.06] px-5 py-4">
                    <div>
                        <h2 id="issue-reporter-title" class="text-lg font-semibold">{{ __('issue_reports.widget.title') }}</h2>
                        <p class="mt-0.5 text-sm text-primary-800/60">{{ __('issue_reports.widget.intro') }}</p>
                    </div>
                    <button type="button" @click="close()" class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl text-primary-800/60 transition hover:bg-primary-800/5 hover:text-primary-800" aria-label="{{ __('issue_reports.widget.cancel') }}">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                    </button>
                </header>

                <div class="flex-1 space-y-4 overflow-y-auto px-5 py-4">
                    {{-- Picture with pen --}}
                    <div x-show="hasImage" class="space-y-2">
                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-rose-50 px-2.5 py-1 font-medium text-rose-700">
                                <span class="h-2 w-2 rounded-full bg-rose-600" aria-hidden="true"></span>
                                {{ __('issue_reports.widget.draw') }}
                            </span>
                            <button type="button" @click="undo()" :disabled="strokes.length === 0" class="rounded-lg px-2 py-1 font-medium text-primary-800/70 hover:bg-primary-800/5 disabled:opacity-40">{{ __('issue_reports.widget.undo') }}</button>
                            <button type="button" @click="clearMarks()" :disabled="strokes.length === 0" class="rounded-lg px-2 py-1 font-medium text-primary-800/70 hover:bg-primary-800/5 disabled:opacity-40">{{ __('issue_reports.widget.clear') }}</button>
                            <span class="ms-auto flex flex-wrap gap-1">
                                <button type="button" @click="retake()" class="rounded-lg px-2 py-1 font-medium text-accent-600 hover:bg-accent-50">{{ __('issue_reports.widget.retake') }}</button>
                                <button type="button" @click="removeImage()" class="rounded-lg px-2 py-1 font-medium text-primary-800/60 hover:bg-primary-800/5">{{ __('issue_reports.widget.remove') }}</button>
                            </span>
                        </div>
                        <div class="overflow-hidden rounded-2xl border border-primary-800/10 bg-sand-50">
                            <canvas x-ref="canvas" class="block h-auto max-h-[55vh] w-full cursor-crosshair object-contain"
                                    style="touch-action: none"
                                    @pointerdown="penDown($event)" @pointermove="penMove($event)"
                                    @pointerup="penUp()" @pointercancel="penUp()" @pointerleave="penUp()"></canvas>
                        </div>
                    </div>

                    {{-- No picture: capture failed or removed --}}
                    <div x-show="!hasImage" class="flex flex-col items-center gap-3 rounded-2xl border border-dashed border-primary-800/15 bg-sand-50 px-4 py-6 text-center">
                        <p class="text-sm text-primary-800/70" x-text="captureFailed ? @js(__('issue_reports.widget.capture_failed')) : @js(__('issue_reports.widget.no_picture'))"></p>
                        <div class="flex flex-wrap justify-center gap-2">
                            <button type="button" @click="retake()" class="btn-ghost btn-sm border border-primary-800/10">{{ __('issue_reports.widget.retake') }}</button>
                            <label class="btn-ghost btn-sm cursor-pointer border border-primary-800/10">
                                {{ __('issue_reports.widget.upload') }}
                                <input type="file" accept="image/png,image/jpeg,image/webp" class="sr-only" @change="upload($event)">
                            </label>
                        </div>
                    </div>

                    <div>
                        <label for="issue-reporter-description" class="mb-1.5 block text-sm font-medium">{{ __('issue_reports.widget.description') }}</label>
                        <textarea id="issue-reporter-description" x-ref="description" x-model="description" rows="3" maxlength="2000" required minlength="3" dir="auto"
                                  placeholder="{{ __('issue_reports.widget.description_placeholder') }}"
                                  class="block w-full rounded-xl border-primary-800/15 text-sm shadow-sm placeholder:text-primary-800/40 focus:border-accent-400 focus:ring-4 focus:ring-accent-400/15"></textarea>
                    </div>

                    @if ($guest)
                        <div>
                            <label for="issue-reporter-email" class="mb-1.5 block text-sm font-medium">{{ __('issue_reports.widget.email') }}</label>
                            <input id="issue-reporter-email" type="email" x-model="email" maxlength="255" dir="ltr" autocomplete="email"
                                   class="block w-full rounded-xl border-primary-800/15 text-sm shadow-sm focus:border-accent-400 focus:ring-4 focus:ring-accent-400/15">
                            <p class="mt-1 text-xs text-primary-800/55">{{ __('issue_reports.widget.email_help') }}</p>
                        </div>
                    @endif

                    <p x-show="error" x-text="error" class="rounded-xl bg-red-50 px-3 py-2 text-sm text-red-700" role="alert"></p>
                </div>

                <footer class="flex items-center justify-end gap-2 border-t border-primary-800/[0.06] px-5 py-3">
                    <button type="button" @click="close()" class="btn-ghost btn-sm border border-primary-800/10">{{ __('issue_reports.widget.cancel') }}</button>
                    <button type="submit" :disabled="busy !== null || description.trim().length < 3" class="btn-accent btn-sm disabled:cursor-not-allowed disabled:opacity-50">
                        <span x-text="busy === 'sending' ? @js(__('issue_reports.widget.sending')) : @js(__('issue_reports.widget.send'))">{{ __('issue_reports.widget.send') }}</span>
                    </button>
                </footer>
            </form>
        </div>
    </div>
@endif
