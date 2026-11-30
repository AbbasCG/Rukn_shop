@php
    $email = config('shop.contact_email');
    $whatsapp = preg_replace('/\D+/', '', (string) config('services.whatsapp.number'));
    $address = config('shop.business.address');
    $socialNames = ['instagram' => 'Instagram', 'facebook' => 'Facebook', 'x' => 'X', 'tiktok' => 'TikTok'];
    $socials = collect(config('shop.social', []))->filter(fn ($url) => filled($url))->only(array_keys($socialNames));
    $honeypot = \App\Http\Controllers\ContactController::HONEYPOT;
@endphp
<x-app-layout :title="__('seo.contact_title')" :description="__('seo.contact_description')">
    <section class="relative isolate overflow-hidden bg-gradient-to-b from-sand-100 via-sand-50 to-sand-50">
        <div class="absolute inset-0 -z-10 pattern-star opacity-60" aria-hidden="true"></div>
        <div class="absolute -start-32 top-24 -z-10 h-80 w-80 rounded-full bg-accent-300/30 blur-3xl" aria-hidden="true"></div>
        <div class="absolute -end-24 bottom-10 -z-10 h-96 w-96 rounded-full bg-oud-300/30 blur-3xl" aria-hidden="true"></div>
        <div class="grain" aria-hidden="true"></div>

        <div class="container-x section-tight">
            <div class="grid gap-12 lg:grid-cols-12 lg:gap-16">
                {{-- Intro + ways to reach us --}}
                <div class="space-y-10 text-start lg:col-span-5">
                    <div class="space-y-5">
                        <p class="eyebrow" data-reveal="up">{{ __('contact.eyebrow') }}</p>
                        <h1 class="display-lg" data-split>{{ __('contact.title') }}</h1>
                        <p class="lead" data-reveal="up" data-reveal-delay="150">{{ __('contact.subtitle') }}</p>
                    </div>

                    <ul class="grid gap-4 sm:grid-cols-2 lg:grid-cols-1" data-reveal-stagger="80">
                        <li data-reveal="up">
                            <a href="mailto:{{ $email }}" class="card card-hover group flex items-start gap-4 p-5">
                                <span class="inline-flex h-11 w-11 flex-shrink-0 items-center justify-center rounded-2xl bg-primary-800 text-oud-300">
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16v12H4zM4 7l8 6 8-6"/></svg>
                                </span>
                                <span class="min-w-0">
                                    <span class="block text-sm font-semibold text-primary-800">{{ __('contact.info.email_label') }}</span>
                                    <span class="block truncate text-sm text-primary-800/70 group-hover:text-accent-500" dir="ltr">{{ $email }}</span>
                                    <span class="mt-1 block text-xs text-primary-800/50">{{ __('contact.methods.email_note') }}</span>
                                </span>
                            </a>
                        </li>

                        @if ($whatsapp !== '')
                            <li data-reveal="up">
                                <a href="https://wa.me/{{ $whatsapp }}" target="_blank" rel="noopener noreferrer" class="card card-hover group flex items-start gap-4 p-5">
                                    <span class="inline-flex h-11 w-11 flex-shrink-0 items-center justify-center rounded-2xl bg-[#25D366]/15 text-[#128C7E]">
                                        <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2a10 10 0 00-8.6 15.1L2 22l5-1.3A10 10 0 1012 2zm0 18.2a8.2 8.2 0 01-4.2-1.2l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1112 20.2zm4.5-6.1c-.2-.1-1.5-.7-1.7-.8s-.4-.1-.6.1-.7.8-.8 1-.3.2-.5.1a6.7 6.7 0 01-3.3-2.9c-.3-.4.3-.4.7-1.3.1-.2 0-.3 0-.4l-.8-1.8c-.2-.5-.4-.4-.6-.4h-.5a1 1 0 00-.7.3 3 3 0 00-.9 2.2 5.2 5.2 0 001.1 2.7 11.8 11.8 0 004.5 4c1.7.7 2.3.8 3.2.6a2.7 2.7 0 001.8-1.2 2.2 2.2 0 00.1-1.3c0-.1-.2-.2-.4-.3z"/></svg>
                                    </span>
                                    <span class="min-w-0">
                                        <span class="block text-sm font-semibold text-primary-800">{{ __('contact.methods.whatsapp') }}</span>
                                        <span class="block text-sm text-primary-800/70 group-hover:text-accent-500">{{ __('contact.methods.whatsapp_note') }}</span>
                                    </span>
                                </a>
                            </li>
                        @endif

                        <li data-reveal="up">
                            <div class="card flex items-start gap-4 p-5">
                                <span class="inline-flex h-11 w-11 flex-shrink-0 items-center justify-center rounded-2xl bg-sand-100 text-primary-800">
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 4h4l2 5-2.5 1.5a11 11 0 005 5L15 13l5 2v4a1 1 0 01-1 1A16 16 0 014 5a1 1 0 011-1z"/></svg>
                                </span>
                                <span class="min-w-0">
                                    <span class="block text-sm font-semibold text-primary-800">{{ __('contact.info.phone_label') }}</span>
                                    <span class="block text-sm text-primary-800/70" dir="ltr">{{ __('contact.info.phone_value') }}</span>
                                    <span class="mt-1 block text-xs text-primary-800/50">{{ __('contact.info.opening_hours_label') }}: {{ __('contact.info.opening_hours_value') }}</span>
                                </span>
                            </div>
                        </li>

                        @if (filled($address))
                            <li data-reveal="up">
                                <div class="card flex items-start gap-4 p-5">
                                    <span class="inline-flex h-11 w-11 flex-shrink-0 items-center justify-center rounded-2xl bg-sand-100 text-primary-800">
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21s-7-6.2-7-11.5a7 7 0 1114 0C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></svg>
                                    </span>
                                    <span class="min-w-0">
                                        <span class="block text-sm font-semibold text-primary-800">{{ __('contact.info.address_label') }}</span>
                                        <span class="block text-sm text-primary-800/70"><bdi>{{ $address }}</bdi></span>
                                    </span>
                                </div>
                            </li>
                        @endif
                    </ul>

                    @if ($socials->isNotEmpty())
                        <div class="space-y-3" data-reveal="up">
                            <p class="text-sm font-semibold text-primary-800">{{ __('contact.methods.socials') }}</p>
                            <div class="flex flex-wrap gap-2">
                                @foreach ($socials as $network => $url)
                                    <a href="{{ $url }}" target="_blank" rel="noopener noreferrer" class="chip hover:border-accent-400 hover:text-accent-500">{{ $socialNames[$network] }}</a>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>

                {{-- The form, in a glass card --}}
                <div class="lg:col-span-7" data-reveal="up" data-reveal-delay="120">
                    <div class="glass relative overflow-hidden rounded-5xl p-6 shadow-lift sm:p-10">
                        <div class="mb-8 space-y-2 text-start">
                            <h2 class="font-heading text-2xl text-primary-800 md:text-3xl">{{ __('contact.form_title') }}</h2>
                            <p class="text-sm text-primary-800/65">{{ __('contact.form_intro') }}</p>
                        </div>

                        <form method="POST" action="{{ r('contact.store') }}" class="space-y-6">
                            @csrf
                            {{-- Honeypot: hidden from people (and screen readers); bots fill it in. --}}
                            <div class="hidden" aria-hidden="true">
                                <label for="contact-{{ $honeypot }}">Website</label>
                                <input id="contact-{{ $honeypot }}" type="text" name="{{ $honeypot }}" value="" tabindex="-1" autocomplete="off">
                            </div>
                            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                                <div>
                                    <label for="contact-name" class="field-label">{{ __('contact.form.name') }}</label>
                                    <input id="contact-name" name="name" type="text" value="{{ old('name', auth()->user()->name ?? '') }}" autocomplete="name" maxlength="100" required @error('name') aria-invalid="true" aria-describedby="contact-name-error" @enderror class="field" placeholder="{{ __('contact.form.name_placeholder') }}" />
                                    @error('name')<p id="contact-name-error" class="mt-1.5 text-xs text-error-dark">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="contact-email" class="field-label">{{ __('contact.form.email') }}</label>
                                    <input id="contact-email" name="email" type="email" value="{{ old('email', auth()->user()->email ?? '') }}" autocomplete="email" maxlength="255" required @error('email') aria-invalid="true" aria-describedby="contact-email-error" @enderror class="field" placeholder="{{ __('contact.form.email_placeholder') }}" dir="ltr" />
                                    @error('email')<p id="contact-email-error" class="mt-1.5 text-xs text-error-dark">{{ $message }}</p>@enderror
                                </div>
                            </div>
                            <div>
                                <label for="contact-subject" class="field-label">{{ __('contact.form.subject') }}</label>
                                <input id="contact-subject" name="subject" type="text" value="{{ old('subject', '') }}" autocomplete="off" maxlength="150" @error('subject') aria-invalid="true" aria-describedby="contact-subject-error" @enderror class="field" placeholder="{{ __('contact.form.subject_placeholder') }}" />
                                @error('subject')<p id="contact-subject-error" class="mt-1.5 text-xs text-error-dark">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="contact-message" class="field-label">{{ __('contact.form.message') }}</label>
                                <textarea id="contact-message" name="message" rows="6" minlength="10" maxlength="5000" required @error('message') aria-invalid="true" aria-describedby="contact-message-error" @enderror class="field resize-y" placeholder="{{ __('contact.form.message_placeholder') }}">{{ old('message') }}</textarea>
                                @error('message')<p id="contact-message-error" class="mt-1.5 text-xs text-error-dark">{{ $message }}</p>@enderror
                            </div>
                            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                                <p class="text-xs text-primary-800/55">{{ __('contact.form_privacy') }} <a href="{{ r('privacy-policy') }}" class="underline underline-offset-2 hover:text-accent-500">{{ __('footer.links.privacy') }}</a></p>
                                <button type="submit" class="btn-accent btn-shine w-full sm:w-auto" data-magnetic>
                                    {{ __('contact.form.submit') }}
                                    <svg class="h-4 w-4 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6l6 6-6 6"/></svg>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Quick answers, linking to the FAQ --}}
    <section class="section-tight">
        <div class="container-x">
            <div class="grid items-start gap-10 lg:grid-cols-3">
                <div class="space-y-4 text-start" data-reveal="up">
                    <p class="eyebrow">{{ __('contact.faq.eyebrow') }}</p>
                    <h2 class="display-md">{{ __('contact.faq.title') }}</h2>
                    <p class="text-primary-800/70">{{ __('contact.faq.subtitle') }}</p>
                    <a href="{{ r('faq') }}" class="link-arrow">
                        {{ __('contact.faq.all') }}
                        <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6l6 6-6 6"/></svg>
                    </a>
                </div>
                <ul class="grid gap-4 sm:grid-cols-2 lg:col-span-2" data-reveal-stagger="70">
                    @foreach (['shipping', 'returns', 'tracking', 'modify'] as $key)
                        <li data-reveal="up">
                            <a href="{{ r('faq') }}#faq-{{ $key }}" class="card card-hover group flex h-full items-center justify-between gap-4 p-5 text-start">
                                <span class="text-sm font-semibold text-primary-800 group-hover:text-accent-500">{{ policy_text("faq.items.$key.q") }}</span>
                                <svg class="h-4 w-4 flex-shrink-0 text-primary-800/40 transition-transform group-hover:translate-x-1 rtl:rotate-180 rtl:group-hover:-translate-x-1" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6l6 6-6 6"/></svg>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </section>
</x-app-layout>
