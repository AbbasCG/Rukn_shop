@extends('layouts.admin', ['title' => __('settings.title')])

@section('content')
@php
    $amount = fn ($value) => rtrim(rtrim(number_format((float) $value, 2, '.', ''), '0'), '.');
    $values['notify_emails'] = implode(', ', $values['notify_emails'] ?? []);
    $values['shipping_flat_rate'] = $amount($values['shipping_flat_rate']);
    $values['shipping_free_threshold'] = $amount($values['shipping_free_threshold']);

    // section => icon and fields; a field is: name => [input type, extra attributes]
    $sections = [
        'business' => ['icon' => 'document-text', 'fields' => [
            'business_name' => ['text', 'required maxlength=120'],
            'business_address' => ['text', 'maxlength=255 placeholder="Damrak 1, 1012 LG Amsterdam"'],
            'business_kvk' => ['text', 'inputmode=numeric maxlength=12 placeholder=12345678'],
            'business_vat_id' => ['text', 'maxlength=20 placeholder=NL001234567B01'],
            'business_iban' => ['text', 'maxlength=42 autocomplete=off placeholder="NL00 BANK 0123 4567 89"'],
        ]],
        'shipping' => ['icon' => 'truck', 'fields' => [
            'shipping_flat_rate' => ['money', 'required'],
            'shipping_free_threshold' => ['money', 'required'],
            'delivery_days_min' => ['number', 'required min=0 max=60'],
            'delivery_days_max' => ['number', 'required min=0 max=60'],
            'return_days' => ['number', 'required min=14 max=365'],
        ]],
        'contact' => ['icon' => 'envelope', 'fields' => [
            'contact_email' => ['email', 'required maxlength=255'],
            'notify_emails' => ['text', 'required'],
            'low_stock_threshold' => ['number', 'required min=0 max=1000'],
        ]],
        'social' => ['icon' => 'link', 'fields' => [
            'social_instagram' => ['url', 'maxlength=255 placeholder="https://www.instagram.com/…"'],
            'social_facebook' => ['url', 'maxlength=255 placeholder="https://www.facebook.com/…"'],
            'social_x' => ['url', 'maxlength=255 placeholder="https://x.com/…"'],
            'social_tiktok' => ['url', 'maxlength=255 placeholder="https://www.tiktok.com/@…"'],
        ]],
    ];

    // Where each open step is solved (null: on the server, see its help text).
    $links = [
        'address' => '#business_address',
        'kvk' => '#business_kvk',
        'vat_id' => '#business_vat_id',
        'iban' => '#business_iban',
        'products' => r('admin.products.create'),
        'photos' => r('admin.products.index'),
        'two_factor' => r('profile.edit') . '#two-factor',
        'mollie' => null,
        'mail' => null,
    ];
    $doneCount = count(array_filter($checklist));
    $codEnabled = (bool) old('cod_enabled', $values['cod_enabled']);
@endphp
<div class="admin-page">
    <div class="admin-header">
        <div>
            <h1 class="admin-title">{{ __('settings.title') }}</h1>
            <p class="admin-subtitle">{{ __('settings.subtitle') }}</p>
        </div>
    </div>

    <div class="grid items-start gap-6 lg:grid-cols-3">
        {{-- What is still missing --}}
        <section class="admin-card lg:sticky lg:top-24 lg:order-2" aria-labelledby="checklist-title">
            <div class="admin-card-header">
                <h2 id="checklist-title" class="admin-card-title">{{ __('settings.checklist.title') }}</h2>
                <span class="pill {{ $openSteps ? 'pill-warning' : 'pill-success' }}" dir="ltr">{{ $doneCount }} / {{ count($checklist) }}</span>
            </div>
            <p class="px-5 pt-4 text-sm text-primary-800/70">
                {{ $openSteps ? trans_choice('settings.checklist.open', $openSteps, ['count' => $openSteps]) : __('settings.checklist.ready') }}
            </p>
            <ul class="space-y-1 p-3">
                @foreach ($checklist as $step => $done)
                    @php $optional = in_array($step, \App\Support\ShopSettings::OPTIONAL, true); @endphp
                    <li class="flex items-start gap-3 rounded-xl px-2 py-2">
                        <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full {{ $done ? 'bg-emerald-600 text-white' : 'border-2 border-primary-800/20' }}">
                            @if ($done)
                                @include('admin.partials.icon', ['name' => 'check', 'class' => 'h-3 w-3'])
                            @endif
                            <span class="sr-only">{{ __($done ? 'settings.checklist.done' : 'settings.checklist.todo') }}</span>
                        </span>
                        <div class="min-w-0 text-sm">
                            @if (! $done && $links[$step])
                                <a href="{{ $links[$step] }}" class="font-medium text-primary-800 underline decoration-accent-400/50 underline-offset-4 hover:decoration-accent-400">{{ __('settings.checklist.steps.' . $step) }}</a>
                            @else
                                <span class="{{ $done ? 'text-primary-800/60' : 'font-medium text-primary-800' }}">{{ __('settings.checklist.steps.' . $step) }}</span>
                            @endif
                            @if ($optional && ! $done)
                                <span class="text-xs text-primary-800/60">({{ __('settings.checklist.optional') }})</span>
                            @endif
                            @unless ($done)
                                <p class="mt-0.5 text-xs leading-relaxed text-primary-800/60">{{ __('settings.checklist.help.' . $step) }}</p>
                            @endunless
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>

        <form method="POST" action="{{ r('admin.settings.update') }}" class="grid min-w-0 gap-6 lg:order-1 lg:col-span-2">
            @csrf
            @method('PUT')

            @foreach ($sections as $section => $info)
                <section class="admin-card" aria-labelledby="section-{{ $section }}">
                    <div class="admin-card-header">
                        <div class="flex items-center gap-3">
                            <span class="stat-icon">@include('admin.partials.icon', ['name' => $info['icon']])</span>
                            <div>
                                <h2 id="section-{{ $section }}" class="admin-card-title">{{ __("settings.sections.$section") }}</h2>
                                <p class="admin-help mt-0.5">{{ __("settings.sections.{$section}_help") }}</p>
                            </div>
                        </div>
                    </div>
                    <div class="admin-card-body grid gap-5 sm:grid-cols-2">
                        @foreach ($info['fields'] as $field => [$type, $extra])
                            @php
                                // A list field reports its errors per item (notify_emails.0).
                                $error = $errors->first($field) ?: $errors->first($field . '.*');
                                $value = old($field, $values[$field]);
                                $value = is_array($value) ? implode(', ', $value) : $value;
                                $hasHelp = \Illuminate\Support\Facades\Lang::has("settings.help.$field");
                                $describedBy = trim(($hasHelp ? "$field-help " : '') . ($error ? "$field-error" : ''));
                                // Free text follows the page direction; codes, amounts and links are left to right.
                                $dir = in_array($field, ['business_name', 'business_address'], true) ? 'auto' : 'ltr';
                            @endphp
                            <div class="{{ in_array($field, ['business_address', 'notify_emails'], true) ? 'sm:col-span-2' : '' }}">
                                <label for="{{ $field }}" class="admin-label">{{ __('settings.fields.' . $field) }}</label>
                                <div class="relative">
                                    @if ($type === 'money')
                                        <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-sm text-primary-800/50" aria-hidden="true">€</span>
                                    @endif
                                    <input id="{{ $field }}" name="{{ $field }}" type="{{ $type === 'money' ? 'text' : $type }}" @if ($type === 'money') inputmode="decimal" @endif
                                           value="{{ $value }}" dir="{{ $dir }}" {!! $extra !!}
                                           @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif @if ($error) aria-invalid="true" @endif
                                           class="admin-input scroll-mt-28 rtl:text-right {{ $type === 'money' ? '!pl-8' : '' }}">
                                </div>
                                @if ($hasHelp)
                                    <p id="{{ $field }}-help" class="admin-help">{{ __("settings.help.$field") }}</p>
                                @endif
                                @if ($error)
                                    <p id="{{ $field }}-error" class="mt-1.5 text-sm text-red-600">{{ $error }}</p>
                                @endif
                            </div>
                        @endforeach

                        @if ($section === 'shipping')
                            <div class="sm:col-span-2">
                                <input type="hidden" name="cod_enabled" value="0">
                                <label class="flex items-start gap-3">
                                    <input type="checkbox" name="cod_enabled" value="1" @checked($codEnabled) class="mt-0.5 h-5 w-5 rounded border-primary-800/20 text-accent-500 focus:ring-accent-400">
                                    <span>
                                        <span class="block text-sm font-medium text-primary-800">{{ __('settings.fields.cod_enabled') }}</span>
                                        <span class="admin-help !mt-0.5 block">{{ __(\App\Support\Payments::onlineEnabled() ? 'settings.help.cod_enabled' : 'settings.help.cod_only') }}</span>
                                    </span>
                                </label>
                            </div>
                        @endif
                    </div>
                </section>
            @endforeach

            <div class="flex justify-end">
                <button type="submit" class="btn-accent">{{ __('settings.save') }}</button>
            </div>
        </form>
    </div>
</div>
@endsection
