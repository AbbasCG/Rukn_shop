@extends('layouts.admin', ['title' => __('admin.categories.create.title')])

@section('content')
<div class="admin-page max-w-5xl">
    <div class="admin-header">
        <div>
            <a href="{{ r('admin.categories.index') }}" class="inline-flex items-center gap-1.5 text-sm text-primary-800/60 hover:text-primary-800">
                @include('admin.partials.icon', ['name' => 'arrow-left', 'class' => 'h-4 w-4 rtl:rotate-180'])
                {{ __('admin_catalog.back_to_categories') }}
            </a>
            <h1 class="admin-title mt-2">{{ __('admin.categories.create.title') }}</h1>
            <p class="admin-subtitle">{{ __('admin.categories.create.subtitle') }}</p>
        </div>
    </div>

    <form action="{{ r('admin.categories.store') }}" method="POST">
        @csrf
        @include('admin.categories.partials.form')
    </form>
</div>
@endsection
