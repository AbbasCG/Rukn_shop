@extends('layouts.admin', ['title' => __('product_import.title')])

@section('content')
<div class="w-full max-w-3xl mx-auto space-y-6">
    <div>
        <a href="{{ r('admin.products.index') }}" class="text-sm text-primary-dark/70 hover:text-primary-dark"><span class="inline-block rtl:rotate-180" aria-hidden="true">←</span> {{ __('admin.products.index.title') }}</a>
        <h1 class="mt-2 text-3xl font-bold text-primary-dark">{{ __('product_import.title') }}</h1>
        <p class="text-sm text-primary-dark/60 mt-1">{{ __('product_import.subtitle') }}</p>
    </div>

    <div class="bg-white rounded-xl shadow p-6 space-y-4">
        <h2 class="text-lg font-semibold text-primary-dark">1. {{ __('product_import.step_download') }}</h2>
        <p class="text-sm text-primary-dark/70">{{ __('product_import.step_download_text') }}</p>
        <a href="{{ r('admin.products-excel.export') }}" class="inline-flex rounded-lg bg-primary-dark px-5 py-2.5 text-sm font-semibold text-white hover:bg-primary-dark/90">{{ __('product_import.download') }}</a>
    </div>

    <div class="bg-white rounded-xl shadow p-6 space-y-3">
        <h2 class="text-lg font-semibold text-primary-dark">2. {{ __('product_import.step_edit') }}</h2>
        <ul class="list-disc ps-5 space-y-1.5 text-sm text-primary-dark/80">
            @foreach (__('product_import.rules') as $rule)
                <li>{{ $rule }}</li>
            @endforeach
        </ul>
    </div>

    <form method="POST" action="{{ r('admin.products-excel.upload') }}" enctype="multipart/form-data" class="bg-white rounded-xl shadow p-6 space-y-4">
        @csrf
        <h2 class="text-lg font-semibold text-primary-dark">3. {{ __('product_import.step_upload') }}</h2>
        <input type="file" name="file" accept=".xlsx" required class="block w-full text-sm">
        @error('file')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
        <p class="text-xs text-primary-dark/60">{{ __('product_import.upload_hint') }}</p>
        <button type="submit" class="rounded-lg bg-primary-dark px-5 py-2.5 text-sm font-semibold text-white hover:bg-primary-dark/90">{{ __('product_import.check') }}</button>
    </form>
</div>
@endsection
