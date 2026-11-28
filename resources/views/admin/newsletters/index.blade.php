@extends('layouts.admin', ['title' => __('newsletter.admin.title')])

@section('content')
<div class="w-full max-w-5xl mx-auto space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-3xl font-bold text-primary-dark">{{ __('newsletter.admin.title') }}</h1>
            <p class="text-sm text-primary-dark/60 mt-1">{{ __('newsletter.admin.subtitle') }}</p>
        </div>
        <a href="{{ r('admin.newsletters.create') }}" class="rounded-lg bg-primary-dark px-5 py-2.5 text-sm font-semibold text-white hover:bg-primary-dark/90">+ {{ __('newsletter.admin.new') }}</a>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white rounded-xl shadow p-5">
            <p class="text-sm text-primary-dark/60">{{ __('newsletter.admin.subscribers') }}</p>
            <p class="mt-1 text-3xl font-bold text-primary-dark">{{ $active }}</p>
            <p class="mt-1 text-xs text-primary-dark/60">
                @foreach ($byLanguage as $language => $total){{ strtoupper($language) }}: {{ $total }}@if (! $loop->last) · @endif @endforeach
            </p>
        </div>
        <div class="bg-white rounded-xl shadow p-5">
            <p class="text-sm text-primary-dark/60">{{ __('newsletter.admin.pending') }}</p>
            <p class="mt-1 text-3xl font-bold text-primary-dark">{{ $pending }}</p>
        </div>
        <div class="bg-white rounded-xl shadow p-5 flex flex-col justify-between">
            <p class="text-sm text-primary-dark/60">{{ __('newsletter.admin.limit', ['per_hour' => (int) config('shop.newsletter.per_hour')]) }}</p>
            <a href="{{ r('admin.newsletters.export') }}" class="mt-3 text-sm font-semibold text-primary-dark underline underline-offset-2">{{ __('newsletter.admin.export') }}</a>
        </div>
    </div>

    <div class="bg-white rounded-xl shadow overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead class="bg-gray-50 text-primary-dark/70">
                <tr>
                    <th class="px-4 py-3 text-start font-medium">{{ __('newsletter.admin.subject') }}</th>
                    <th class="px-4 py-3 text-start font-medium">{{ __('newsletter.admin.status') }}</th>
                    <th class="px-4 py-3 text-start font-medium">{{ __('newsletter.admin.sent') }}</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($newsletters as $newsletter)
                    <tr>
                        <td class="px-4 py-3 font-medium text-primary-dark"><bdi>{{ $newsletter->text('subject', app()->getLocale())[0] }}</bdi></td>
                        <td class="px-4 py-3">
                            <span @class([
                                'rounded-full px-2.5 py-1 text-xs font-semibold',
                                'bg-gray-100 text-gray-700' => $newsletter->status === 'draft',
                                'bg-amber-50 text-amber-800' => $newsletter->status === 'sending',
                                'bg-emerald-50 text-emerald-700' => $newsletter->status === 'sent',
                            ])>{{ __('newsletter.admin.statuses.' . $newsletter->status) }}</span>
                        </td>
                        <td class="px-4 py-3 text-primary-dark/70">
                            @if (! $newsletter->isDraft())
                                {{ $newsletter->sent_count }} / {{ $newsletter->recipients }}
                                @if ($newsletter->finished_at) · {{ $newsletter->finished_at->translatedFormat('j M Y H:i') }} @endif
                            @else — @endif
                        </td>
                        <td class="px-4 py-3 text-end">
                            <a href="{{ r('admin.newsletters.edit', $newsletter) }}" class="text-sm font-semibold text-primary-dark underline underline-offset-2">{{ $newsletter->isDraft() ? __('newsletter.admin.edit') : __('newsletter.admin.view') }}</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-8 text-center text-primary-dark/60">{{ __('newsletter.admin.none') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $newsletters->links() }}
</div>
@endsection
