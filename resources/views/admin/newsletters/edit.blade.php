@extends('layouts.admin', ['title' => __('newsletter.admin.title')])

@section('content')
@php
    $languages = ['nl' => 'Nederlands', 'en' => 'English', 'ar' => 'العربية'];
    $editable = ! $newsletter->exists || $newsletter->isDraft();
    $chosen = array_map('intval', old('product_ids', $newsletter->product_ids ?? []));
@endphp
<div class="w-full max-w-4xl mx-auto space-y-6">
    <div>
        <a href="{{ r('admin.newsletters.index') }}" class="text-sm text-primary-dark/70 hover:text-primary-dark"><span class="inline-block rtl:rotate-180" aria-hidden="true">←</span> {{ __('newsletter.admin.title') }}</a>
        <h1 class="mt-2 text-3xl font-bold text-primary-dark">{{ $newsletter->exists ? __('newsletter.admin.edit_title') : __('newsletter.admin.new') }}</h1>
        <p class="text-sm text-primary-dark/60 mt-1">{{ __('newsletter.admin.languages_hint') }}</p>
    </div>

    <form method="POST" action="{{ $newsletter->exists ? r('admin.newsletters.update', $newsletter) : r('admin.newsletters.store') }}" class="space-y-6">
        @csrf
        @if ($newsletter->exists) @method('PUT') @endif
        <fieldset @disabled(! $editable) class="space-y-6">
            @foreach ($languages as $code => $language)
                <div class="bg-white rounded-xl shadow p-6 space-y-3">
                    <h2 class="font-semibold text-primary-dark">{{ $language }}</h2>
                    <label class="block text-sm text-primary-dark">{{ __('newsletter.admin.subject') }}
                        <input type="text" name="subject[{{ $code }}]" maxlength="150" value="{{ old('subject.' . $code, $newsletter->subject[$code] ?? '') }}"
                               dir="{{ $code === 'ar' ? 'rtl' : 'ltr' }}" lang="{{ $code }}" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2">
                    </label>
                    @error('subject.' . $code)<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                    <label class="block text-sm text-primary-dark">{{ __('newsletter.admin.body') }}
                        <textarea name="body[{{ $code }}]" rows="8" maxlength="10000" dir="{{ $code === 'ar' ? 'rtl' : 'ltr' }}" lang="{{ $code }}"
                                  class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2">{{ old('body.' . $code, $newsletter->body[$code] ?? '') }}</textarea>
                    </label>
                    @error('body.' . $code)<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
            @endforeach

            <div class="bg-white rounded-xl shadow p-6 space-y-3">
                <h2 class="font-semibold text-primary-dark">{{ __('newsletter.admin.products') }}</h2>
                <p class="text-xs text-primary-dark/60">{{ __('newsletter.admin.products_hint') }}</p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 max-h-72 overflow-y-auto">
                    @foreach ($products as $product)
                        <label class="flex items-center gap-2 text-sm text-primary-dark">
                            <input type="checkbox" name="product_ids[]" value="{{ $product->id }}" @checked(in_array($product->id, $chosen, true))>
                            <bdi>{{ $product->name }}</bdi>
                        </label>
                    @endforeach
                </div>
                @error('product_ids')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
        </fieldset>
        @if ($editable)
            <button type="submit" class="rounded-lg bg-primary-dark px-5 py-2.5 text-sm font-semibold text-white hover:bg-primary-dark/90">{{ __('newsletter.admin.save') }}</button>
        @endif
    </form>

    @if ($newsletter->exists)
        <div class="bg-white rounded-xl shadow p-6 flex flex-wrap items-center gap-3">
            <form method="POST" action="{{ r('admin.newsletters.test', $newsletter) }}">
                @csrf
                <button type="submit" class="rounded-lg border border-primary-gray px-4 py-2 text-sm font-semibold text-primary-dark hover:bg-primary-gray">{{ __('newsletter.admin.send_test') }}</button>
            </form>
            @if ($newsletter->isDraft())
                <form method="POST" action="{{ r('admin.newsletters.send', $newsletter) }}"
                      onsubmit="return confirm(@js(__('newsletter.admin.send_confirm', ['count' => \App\Models\NewsletterSubscriber::active()->count()])))">
                    @csrf
                    <button type="submit" class="rounded-lg bg-primary-dark px-4 py-2 text-sm font-semibold text-white hover:bg-primary-dark/90">{{ __('newsletter.admin.send', ['count' => \App\Models\NewsletterSubscriber::active()->count()]) }}</button>
                </form>
                <form method="POST" action="{{ r('admin.newsletters.destroy', $newsletter) }}" onsubmit="return confirm(@js(__('newsletter.admin.delete_confirm')))" class="ms-auto">
                    @csrf @method('DELETE')
                    <button type="submit" class="rounded-lg px-3 py-2 text-sm text-red-600 hover:bg-red-50">{{ __('newsletter.admin.delete') }}</button>
                </form>
            @else
                <span class="text-sm text-primary-dark/70">{{ __('newsletter.admin.statuses.' . $newsletter->status) }}: {{ $newsletter->sent_count }} / {{ $newsletter->recipients }}</span>
            @endif
        </div>
    @endif
</div>
@endsection
