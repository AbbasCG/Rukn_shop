@extends('layouts.admin', ['title' => __('ai_tools.blog.title')])

@section('content')
<div class="admin-page">
    <div class="admin-header">
        <div>
            <h1 class="admin-title">{{ __('ai_tools.blog.title') }}</h1>
            <p class="admin-subtitle max-w-2xl">{{ __('ai_tools.blog.subtitle') }}</p>
        </div>
        <a href="{{ r('admin.posts.create') }}" class="btn-accent btn-sm">
            @include('admin.partials.icon', ['name' => 'plus', 'class' => 'h-4 w-4'])
            {{ __('ai_tools.blog.new') }}
        </a>
    </div>

    <div class="admin-card overflow-hidden">
        @if ($posts->count())
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>{{ __('ai_tools.blog.field_title') }}</th>
                            <th>{{ __('ai_tools.blog.languages') }}</th>
                            <th>{{ __('ai_tools.blog.status') }}</th>
                            <th class="text-end"><span class="sr-only">{{ __('ai_tools.blog.edit') }}</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($posts as $post)
                            <tr>
                                <td class="max-w-md">
                                    <a href="{{ r('admin.posts.edit', $post) }}" class="font-medium text-primary-800 hover:text-accent-500">{{ $post->text('title') }}</a>
                                    <p class="truncate text-xs text-primary-800/45" dir="ltr">/blog/{{ $post->slug }}</p>
                                </td>
                                <td class="whitespace-nowrap text-xs">
                                    @foreach (\App\Models\Post::LOCALES as $code)
                                        <span class="me-1 {{ $post->hasLanguage($code) ? 'text-emerald-700' : 'text-primary-800/30 line-through' }}">{{ strtoupper($code) }}</span>
                                    @endforeach
                                </td>
                                <td>
                                    @if ($post->isPublished())
                                        <span class="pill pill-success">{{ __('ai_tools.blog.published') }}</span>
                                    @else
                                        <span class="pill pill-neutral">{{ __('ai_tools.blog.draft') }}</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <a href="{{ r('admin.posts.edit', $post) }}" class="icon-btn" aria-label="{{ __('ai_tools.blog.edit') }}">
                                        @include('admin.partials.icon', ['name' => 'pencil', 'class' => 'h-4 w-4'])
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="admin-card-body text-center text-sm text-primary-800/60">{{ __('ai_tools.blog.none') }}</div>
        @endif
    </div>
    {{ $posts->links() }}
</div>
@endsection
