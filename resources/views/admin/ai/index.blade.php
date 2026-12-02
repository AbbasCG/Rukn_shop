@extends('layouts.admin', ['title' => __('ai_tools.hub.title')])

@section('content')
@php
    $tools = [
        ['route' => 'admin.ai.whatsapp', 'icon' => 'chat', 'key' => 'whatsapp'],
        ['route' => 'admin.ai.ask', 'icon' => 'chart-bar', 'key' => 'ask'],
        ['route' => 'admin.ai.seasons', 'icon' => 'calendar', 'key' => 'seasons'],
        ['route' => 'admin.posts.index', 'icon' => 'document-text', 'key' => 'blog'],
    ];
    $percent = $dailyLimit > 0 ? min(100, round($usedToday / $dailyLimit * 100)) : 0;
@endphp
<div class="admin-page">
    <div class="admin-header">
        <div>
            <h1 class="admin-title">{{ __('ai_tools.hub.title') }}</h1>
            <p class="admin-subtitle">{{ __('ai_tools.hub.subtitle', ['model' => $model]) }}</p>
        </div>
    </div>

    {{-- Usage today --}}
    <div class="grid gap-4 sm:grid-cols-2">
        <div class="stat-card">
            <p class="stat-label">{{ __('ai_tools.hub.usage_admin') }}</p>
            <p class="stat-value">{{ $usedToday }} <span class="text-base font-normal text-primary-800/50">/ {{ $dailyLimit }}</span></p>
            <div class="mt-3 h-2 overflow-hidden rounded-full bg-sand-100"><div class="h-full rounded-full bg-accent-400" style="width: {{ $percent }}%"></div></div>
        </div>
        <div class="stat-card">
            <p class="stat-label">{{ __('ai_tools.hub.usage_chat') }}</p>
            <p class="stat-value">{{ $chatToday }} <span class="text-base font-normal text-primary-800/50">/ {{ $chatLimit }}</span></p>
            <p class="mt-2 text-xs text-primary-800/55">{{ __('ai_tools.hub.usage_help') }}</p>
        </div>
    </div>

    {{-- Tools --}}
    <section class="admin-card">
        <div class="admin-card-header">
            <h2 class="admin-card-title">{{ __('ai_tools.hub.tools') }}</h2>
        </div>
        <div class="admin-card-body grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($tools as $tool)
                <a href="{{ r($tool['route']) }}" class="group flex flex-col gap-2 rounded-2xl border border-primary-800/10 p-4 transition hover:border-accent-400 hover:shadow-soft">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-accent-400 to-oud-500 text-white">
                        @include('admin.partials.icon', ['name' => $tool['icon'], 'class' => 'h-5 w-5'])
                    </span>
                    <span class="font-semibold text-primary-800">{{ __('ai_tools.hub.tool_' . $tool['key']) }}</span>
                    <span class="text-xs leading-relaxed text-primary-800/60">{{ __('ai_tools.hub.tool_' . $tool['key'] . '_help') }}</span>
                </a>
            @endforeach
        </div>
    </section>

    {{-- Switches --}}
    <form method="POST" action="{{ r('admin.ai.update') }}" class="admin-card">
        @csrf
        @method('PUT')
        <div class="admin-card-header">
            <div>
                <h2 class="admin-card-title">{{ __('ai_tools.hub.features') }}</h2>
                <p class="admin-help mt-0.5">{{ __('ai_tools.hub.features_help') }}</p>
            </div>
            <button type="submit" class="btn-accent btn-sm !h-9 !px-4">{{ __('ai_tools.hub.save') }}</button>
        </div>
        <ul class="divide-y divide-primary-800/[0.06]">
            @foreach ($features as $feature => $on)
                <li class="flex items-start justify-between gap-4 px-5 py-4" x-data="{ on: @js($on) }">
                    <div>
                        <p id="feature-{{ $feature }}" class="text-sm font-semibold text-primary-800">{{ __('ai_tools.features.' . $feature) }}</p>
                        <p class="mt-0.5 text-xs leading-relaxed text-primary-800/60">{{ __('ai_tools.features.' . $feature . '_help') }}</p>
                    </div>
                    <input type="hidden" name="features[{{ $feature }}]" :value="on ? 1 : 0" value="{{ $on ? 1 : 0 }}">
                    <button type="button" role="switch" :aria-checked="on.toString()" aria-checked="{{ $on ? 'true' : 'false' }}" aria-labelledby="feature-{{ $feature }}" @click="on = !on"
                            class="relative inline-flex h-6 w-11 shrink-0 items-center rounded-full transition-colors duration-300" :class="on ? 'bg-accent-400' : 'bg-primary-800/15'">
                        <span class="inline-block h-5 w-5 transform rounded-full bg-white shadow transition-transform duration-300"
                              :class="on ? 'translate-x-[1.375rem] rtl:-translate-x-[1.375rem]' : 'translate-x-0.5 rtl:-translate-x-0.5'"></span>
                    </button>
                </li>
            @endforeach
        </ul>
    </form>
</div>
@endsection
