@extends('layouts.admin', ['title' => __('product_import.title')])

@section('content')
<div class="admin-page max-w-5xl">
    <div class="admin-header">
        <div>
            <a href="{{ r('admin.products.index') }}" class="inline-flex items-center gap-1.5 text-sm text-primary-800/60 hover:text-primary-800">
                @include('admin.partials.icon', ['name' => 'arrow-left', 'class' => 'h-4 w-4 rtl:rotate-180'])
                {{ __('admin.products.index.title') }}
            </a>
            <h1 class="admin-title mt-2">{{ __('product_import.title') }}</h1>
            <p class="admin-subtitle">{{ __('product_import.subtitle') }}</p>
        </div>
    </div>

    @include('admin.products.excel.steps', ['current' => 1])

    <div class="grid gap-6 lg:grid-cols-2" data-reveal="up" data-reveal-stagger="60">
        {{-- 1. Download --}}
        <section class="admin-card flex flex-col">
            <div class="admin-card-body flex flex-1 flex-col gap-4">
                <div class="flex items-center gap-3">
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-accent-50 text-sm font-semibold text-accent-600">1</span>
                    <h2 class="admin-card-title">{{ __('product_import.step_download') }}</h2>
                </div>
                <p class="text-sm leading-relaxed text-primary-800/70">{{ __('product_import.step_download_text') }}</p>
                <div class="mt-auto">
                    <a href="{{ r('admin.products-excel.export') }}" class="btn-primary btn-sm">
                        @include('admin.partials.icon', ['name' => 'download', 'class' => 'h-4 w-4'])
                        {{ __('product_import.download') }}
                    </a>
                </div>
            </div>
        </section>

        {{-- 3. Upload --}}
        <form method="POST" action="{{ r('admin.products-excel.upload') }}" enctype="multipart/form-data"
              class="admin-card order-last flex flex-col lg:order-none lg:row-span-2" x-data="{ fileName: '', over: false }">
            @csrf
            <div class="admin-card-body flex flex-1 flex-col gap-4">
                <div class="flex items-center gap-3">
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-accent-50 text-sm font-semibold text-accent-600">3</span>
                    <h2 class="admin-card-title">{{ __('product_import.step_upload') }}</h2>
                </div>

                <label class="relative flex flex-1 cursor-pointer flex-col items-center justify-center gap-2 rounded-2xl border-2 border-dashed px-6 py-10 text-center transition has-[:focus-visible]:ring-4 has-[:focus-visible]:ring-accent-400/20"
                       :class="over ? 'border-accent-400 bg-accent-50/60' : (fileName ? 'border-emerald-300 bg-emerald-50/50' : 'border-primary-800/15 bg-sand-50 hover:border-accent-400/60')"
                       @dragover="over = true" @dragleave="over = false" @drop="over = false">
                    <input type="file" name="file" accept=".xlsx" required
                           class="absolute inset-0 h-full w-full cursor-pointer opacity-0"
                           @change="fileName = $event.target.files[0]?.name ?? ''">
                    <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-white shadow-sm"
                          :class="fileName ? 'text-emerald-600' : 'text-accent-500'">
                        @include('admin.partials.icon', ['name' => 'arrow-up-tray', 'class' => 'h-6 w-6'])
                    </span>
                    <span class="text-sm font-semibold text-primary-800" x-show="!fileName">{{ __('admin_catalog.excel.choose_file') }}</span>
                    <span class="break-all text-sm font-semibold text-emerald-700" x-show="fileName" x-cloak dir="ltr" x-text="fileName"></span>
                    <span class="text-xs text-primary-800/50" x-show="!fileName">{{ __('admin_catalog.excel.or_drop') }}</span>
                    <span class="text-xs text-primary-800/40">{{ __('admin_catalog.excel.max_size') }}</span>
                </label>
                @error('file')<p class="text-sm text-red-600">{{ $message }}</p>@enderror

                <p class="flex items-start gap-2 text-xs text-primary-800/60">
                    <span class="mt-0.5 shrink-0 text-emerald-600">@include('admin.partials.icon', ['name' => 'check', 'class' => 'h-3.5 w-3.5'])</span>
                    {{ __('product_import.upload_hint') }}
                </p>
                <button type="submit" class="btn-accent btn-sm self-start">{{ __('product_import.check') }}</button>
            </div>
        </form>

        {{-- 2. Edit --}}
        <section class="admin-card">
            <div class="admin-card-body space-y-4">
                <div class="flex items-center gap-3">
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-accent-50 text-sm font-semibold text-accent-600">2</span>
                    <h2 class="admin-card-title">{{ __('product_import.step_edit') }}</h2>
                </div>
                <ul class="space-y-2.5 text-sm leading-relaxed text-primary-800/75">
                    @foreach (__('product_import.rules') as $rule)
                        <li class="flex gap-2.5">
                            <span class="mt-2 h-1.5 w-1.5 shrink-0 rounded-full bg-oud-400" aria-hidden="true"></span>
                            <span>{{ $rule }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    </div>
</div>
@endsection
