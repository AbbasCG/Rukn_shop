@php
    $m = fn (string $key) => __("pages.mabkharas.$key");
    $img = fn (string $name) => asset("images/mabkhara/$name.jpg");
    $arrow = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6 6 6-6 6"/></svg>';
    $check = '<svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m5 13 4 4L19 7"/></svg>';
    $shopLink = $category ? r('products.index', ['category' => $category->slug]) : r('products.index');

    $models = [
        'round' => [
            'images' => [['round-trio', $m('alt_round')], ['round-box', $m('alt_round_box')], ['round-boxes', $m('alt_round_box')]],
            'colors' => [['#1F1D20', $m('black')]],
        ],
        'hex' => [
            'images' => [['hex-white-black', $m('alt_hex')], ['hex-trio', $m('alt_hex')], ['hex-boxes', $m('alt_hex_box')]],
            'colors' => [['#F3EFE6', $m('white')], ['#1F1D20', $m('black')]],
        ],
    ];

    $features = [
        ['charcoal', 'M12 3c2 3 5 5.5 5 9.5A5 5 0 0 1 7 12.5C7 9 9.5 7 10 4.5 11 6 11.5 7 12 3Z M3 3l18 18'],
        ['button', 'M12 3v8 M7.05 6.05a7 7 0 1 0 9.9 0'],
        ['mesh', 'M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18Z M8 9h.01M12 9h.01M16 9h.01M8 13h.01M12 13h.01M16 13h.01M10 17h.01M14 17h.01'],
        ['gift', 'M20 12v9H4v-9 M2 7h20v5H2z M12 22V7 M12 7H7.5a2.5 2.5 0 1 1 0-5C11 2 12 7 12 7Zm0 0h4.5a2.5 2.5 0 1 0 0-5C13 2 12 7 12 7Z'],
    ];

    // Hotspots on the accessories photo (percent of the image; the photo is not mirrored in RTL).
    $boxItems = [
        ['box_device', 81, 36],
        ['box_cable', 11, 73],
        ['box_tweezers', 32, 58],
        ['box_brush', 38, 72],
        ['box_mesh', 55, 72],
    ];
@endphp
<x-app-layout :title="$m('seo_title')" :description="$m('seo_description')">

    {{-- 1. HERO --}}
    <section class="relative isolate overflow-hidden bg-primary-800 text-primary-50">
        <div class="absolute inset-0 -z-10 bg-gradient-to-br from-primary-900 via-primary-800 to-accent-900/50" aria-hidden="true"></div>
        <div class="absolute inset-0 -z-10 pattern-star opacity-30" aria-hidden="true"></div>
        <div class="absolute -top-40 end-[-10rem] -z-10 h-[32rem] w-[32rem] rounded-full bg-accent-400/25 blur-3xl" aria-hidden="true"></div>
        <div class="absolute -bottom-40 start-[-8rem] -z-10 h-96 w-96 rounded-full bg-oud-400/20 blur-3xl" aria-hidden="true"></div>
        <div class="grain" aria-hidden="true"></div>

        <div class="container-x grid items-center gap-12 py-16 md:grid-cols-2 md:py-24 lg:gap-16">
            <div class="max-w-xl space-y-6 text-start">
                <p class="eyebrow text-oud-300" data-reveal="up">{{ $m('eyebrow') }}</p>
                <h1 class="font-heading text-display-xl text-white" data-split>{{ $m('title') }}</h1>
                <p class="text-lg leading-relaxed text-primary-50/75" data-reveal="up" data-reveal-delay="200">{{ $m('intro') }}</p>
                <div class="flex flex-wrap gap-3 pt-2" data-reveal="up" data-reveal-delay="300">
                    <a href="#shop" class="btn-accent btn-shine" data-magnetic>
                        {{ $m('hero_shop') }}
                        <span class="h-4 w-4 rtl:rotate-180">{!! $arrow !!}</span>
                    </a>
                    <a href="#models" class="btn-outline-light">{{ $m('hero_models') }}</a>
                </div>
                <ul class="flex flex-wrap gap-2 pt-4" data-reveal="up" data-reveal-delay="400">
                    @foreach (['chip_charcoal', 'chip_usb', 'chip_gift'] as $chip)
                        <li class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-3 py-1.5 text-sm font-medium text-white/85 ring-1 ring-white/15">
                            <span class="text-oud-300">{!! $check !!}</span>{{ $m($chip) }}
                        </li>
                    @endforeach
                </ul>
            </div>

            {{-- Photo composition --}}
            <div class="relative mx-auto h-[440px] w-full max-w-md sm:h-[520px] md:h-[580px]" data-reveal="up" data-reveal-delay="150" data-tilt data-tilt-max="5">
                <div class="arch-mask absolute inset-y-0 start-[8%] w-[66%] overflow-hidden bg-sand-100 shadow-lift ring-1 ring-white/10" data-tilt-depth="20">
                    <img src="{{ $img('round-trio') }}" alt="{{ $m('alt_round') }}" fetchpriority="high"
                         class="h-full w-full object-cover">
                </div>
                <div class="absolute end-0 top-[12%] w-[42%] rotate-3 overflow-hidden rounded-3xl bg-sand-100 shadow-lift ring-4 ring-primary-800 animate-float" data-tilt-depth="45">
                    <img src="{{ $img('hex-white-black') }}" alt="{{ $m('alt_hex') }}" class="aspect-[3/4] w-full object-cover">
                </div>
                <div class="absolute bottom-[6%] end-[4%] w-[36%] -rotate-2 overflow-hidden rounded-3xl bg-sand-100 shadow-lift ring-4 ring-primary-800 animate-float [animation-delay:-3s]" data-tilt-depth="60">
                    <img src="{{ $img('round-accessories') }}" alt="{{ $m('alt_box') }}" class="aspect-[3/4] w-full object-cover">
                </div>
                <span class="absolute start-0 top-[58%] inline-flex items-center gap-2 rounded-2xl bg-white px-4 py-2.5 text-sm font-semibold text-primary-800 shadow-lift animate-float [animation-delay:-1.5s]" data-tilt-depth="70">
                    <span class="flex h-7 w-7 items-center justify-center rounded-full bg-accent-400 text-white">{!! $check !!}</span>
                    {{ $m('chip_charcoal') }}
                </span>
            </div>
        </div>
    </section>

    {{-- 2. FEATURES --}}
    <section class="section-tight bg-sand-50">
        <div class="container-x">
            <h2 class="sr-only">{{ $m('features_title') }}</h2>
            <ul class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4" data-reveal-stagger="90">
                @foreach ($features as [$key, $path])
                    <li class="card flex h-full flex-col gap-3 p-6 text-start" data-reveal="up">
                        <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-accent-50 text-accent-500">
                            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $path }}"/></svg>
                        </span>
                        <h3 class="text-lg font-semibold text-primary-800">{{ $m('f_' . $key) }}</h3>
                        <p class="text-sm leading-relaxed text-primary-800/70">{{ $m('f_' . $key . '_text') }}</p>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    {{-- 3. THE TWO MODELS --}}
    <section id="models" class="section scroll-mt-24 overflow-hidden bg-white">
        <div class="container-x">
            <div class="max-w-2xl text-start">
                <p class="eyebrow" data-reveal="up">{{ $m('models_eyebrow') }}</p>
                <h2 class="display-lg mt-4" data-split>{{ $m('models_title') }}</h2>
            </div>

            <div class="mt-12 grid gap-8 lg:grid-cols-2 lg:gap-10">
                @foreach ($models as $key => $model)
                    <article class="group overflow-hidden rounded-5xl bg-sand-50 ring-1 ring-primary-800/5 {{ $loop->last ? 'lg:mt-16' : '' }}"
                             x-data="{ shown: 0 }" data-reveal="up">
                        <div class="relative aspect-[4/5] overflow-hidden bg-sand-100 sm:aspect-[5/5]">
                            @foreach ($model['images'] as $i => [$file, $alt])
                                <img src="{{ $img($file) }}" alt="{{ $alt }}" loading="lazy"
                                     class="absolute inset-0 h-full w-full object-cover transition duration-700 ease-out-expo group-hover:scale-[1.03] {{ $i > 0 ? 'opacity-0' : '' }}"
                                     x-bind:class="shown === {{ $i }} ? 'opacity-100' : 'opacity-0'">
                            @endforeach
                            <div class="absolute inset-x-0 bottom-0 flex justify-center gap-2 bg-gradient-to-t from-primary-900/40 to-transparent p-4 pt-12">
                                @foreach ($model['images'] as $i => [$file, $alt])
                                    <button type="button" @click="shown = {{ $i }}"
                                            class="h-14 w-11 overflow-hidden rounded-xl ring-2 transition"
                                            x-bind:class="shown === {{ $i }} ? 'ring-white scale-105' : 'ring-white/30 opacity-80 hover:opacity-100'"
                                            aria-label="{{ $alt }} ({{ $i + 1 }})">
                                        <img src="{{ $img($file) }}" alt="" loading="lazy" class="h-full w-full object-cover">
                                    </button>
                                @endforeach
                            </div>
                        </div>
                        <div class="space-y-4 p-6 text-start sm:p-8">
                            <h3 class="font-heading text-display-md text-primary-800">{{ $m($key . '_name') }}</h3>
                            <p class="text-primary-800/70">{{ $m($key . '_tagline') }}</p>
                            <ul class="space-y-2">
                                @foreach ([1, 2, 3] as $n)
                                    <li class="flex items-start gap-2.5 text-sm text-primary-800/85">
                                        <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-accent-400 text-white">{!! $check !!}</span>
                                        {{ $m($key . '_p' . $n) }}
                                    </li>
                                @endforeach
                            </ul>
                            <div class="flex items-center gap-3 pt-2 text-sm">
                                <span class="text-primary-800/60">{{ $m('colors') }}</span>
                                @foreach ($model['colors'] as [$hex, $name])
                                    <span class="inline-flex items-center gap-1.5 text-primary-800/80">
                                        <span class="h-5 w-5 rounded-full ring-1 ring-primary-800/15" style="background: {{ $hex }}"></span>{{ $name }}
                                    </span>
                                @endforeach
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 4. IN THE BOX (hotspots) --}}
    <section class="section overflow-hidden bg-sand-50" x-data="{ active: null }">
        <div class="container-x grid items-center gap-12 md:grid-cols-2 lg:gap-20">
            <div class="relative mx-auto w-full max-w-md" data-reveal="up">
                <div class="relative overflow-hidden rounded-5xl shadow-lift">
                    <img src="{{ $img('round-accessories') }}" alt="{{ $m('alt_box') }}" loading="lazy" class="block w-full">
                    @foreach ($boxItems as $i => [$key, $x, $y])
                        <button type="button" class="absolute -translate-x-1/2 -translate-y-1/2" style="left: {{ $x }}%; top: {{ $y }}%"
                                @mouseenter="active = {{ $i }}" @mouseleave="active = null" @focus="active = {{ $i }}" @blur="active = null"
                                aria-label="{{ $m($key) }}">
                            <span class="absolute inset-0 animate-ping rounded-full bg-accent-400/60"></span>
                            <span class="relative flex h-8 w-8 items-center justify-center rounded-full bg-accent-400 text-sm font-bold text-white shadow-lift ring-4 ring-white transition"
                                  x-bind:class="active === {{ $i }} && 'scale-125'">{{ $i + 1 }}</span>
                        </button>
                    @endforeach
                </div>
            </div>
            <div class="space-y-6 text-start">
                <p class="eyebrow" data-reveal="up">{{ $m('box_eyebrow') }}</p>
                <h2 class="display-lg" data-split>{{ $m('box_title') }}</h2>
                <p class="lead" data-reveal="up">{{ $m('box_text') }}</p>
                <ol class="space-y-2" data-reveal-stagger="70">
                    @foreach ($boxItems as $i => [$key])
                        <li data-reveal="up" @mouseenter="active = {{ $i }}" @mouseleave="active = null"
                            class="flex items-center gap-3 rounded-2xl px-4 py-3 transition"
                            x-bind:class="active === {{ $i }} ? 'bg-white shadow-soft' : 'bg-transparent'">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-primary-800 text-sm font-bold text-white transition"
                                  x-bind:class="active === {{ $i }} && '!bg-accent-400'">{{ $i + 1 }}</span>
                            <span class="font-medium text-primary-800">{{ $m($key) }}</span>
                        </li>
                    @endforeach
                </ol>
            </div>
        </div>
    </section>

    {{-- 5. HOW TO USE --}}
    <section class="section bg-white">
        <div class="container-x">
            <div class="mx-auto max-w-2xl text-center">
                <p class="eyebrow" data-reveal="up">{{ $m('steps_eyebrow') }}</p>
                <h2 class="display-lg mt-4" data-split>{{ $m('steps_title') }}</h2>
            </div>
            <ol class="mt-12 grid gap-6 md:grid-cols-3" data-reveal-stagger="120">
                @foreach ([1, 2, 3] as $n)
                    <li class="relative overflow-hidden rounded-4xl bg-sand-50 p-8 text-start ring-1 ring-primary-800/5" data-reveal="up">
                        <span class="font-heading text-7xl leading-none text-accent-400/25" aria-hidden="true">0{{ $n }}</span>
                        <p class="mt-4 text-lg font-medium leading-relaxed text-primary-800">{{ $m('step' . $n) }}</p>
                    </li>
                @endforeach
            </ol>
            <p class="mx-auto mt-8 flex max-w-3xl items-start gap-3 rounded-2xl bg-amber-50 px-5 py-4 text-sm leading-relaxed text-amber-900 ring-1 ring-amber-200" data-reveal="up">
                <svg class="mt-0.5 h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/></svg>
                {{ $m('tip') }}
            </p>
        </div>
    </section>

    {{-- 6. SHOP --}}
    <section id="shop" class="section scroll-mt-24 bg-sand-50">
        <div class="container-x">
            <div class="flex flex-col gap-6 sm:flex-row sm:items-end sm:justify-between">
                <div class="max-w-2xl text-start">
                    <p class="eyebrow" data-reveal="up">{{ $m('shop_eyebrow') }}</p>
                    <h2 class="display-lg mt-4" data-split>{{ $m('shop_title') }}</h2>
                </div>
                <a href="{{ $shopLink }}" class="btn-ghost shrink-0" data-reveal="up">
                    {{ $m('shop_all') }}
                    <span class="h-4 w-4 rtl:rotate-180">{!! $arrow !!}</span>
                </a>
            </div>

            @if ($products->isNotEmpty())
                <div class="mt-12 grid grid-cols-2 gap-x-4 gap-y-10 lg:grid-cols-4 lg:gap-x-6" data-reveal-stagger="90">
                    @foreach ($products as $product)
                        <div data-reveal="up"><x-product-card :product="$product" /></div>
                    @endforeach
                </div>
            @else
                <p class="mt-12 rounded-4xl border border-dashed border-primary-800/15 bg-white px-6 py-12 text-center text-primary-800/70" data-reveal="up">{{ $m('shop_empty') }}</p>
            @endif
        </div>
    </section>

    {{-- 7. BAKHOOR GUIDE --}}
    <section class="relative isolate overflow-hidden bg-primary-800 py-16 text-primary-50 md:py-20">
        <div class="absolute inset-0 -z-10 pattern-star opacity-25" aria-hidden="true"></div>
        <div class="container-x flex flex-col items-start justify-between gap-6 text-start md:flex-row md:items-center">
            <div class="max-w-xl" data-reveal="up">
                <h2 class="font-heading text-display-md text-white">{{ $m('guide_title') }}</h2>
                <p class="mt-3 text-primary-50/75">{{ $m('guide_text') }}</p>
            </div>
            <a href="{{ r('bakhoor-guide') }}" class="btn-accent btn-shine shrink-0" data-reveal="up" data-magnetic>
                {{ $m('guide_button') }}
                <span class="h-4 w-4 rtl:rotate-180">{!! $arrow !!}</span>
            </a>
        </div>
    </section>
</x-app-layout>
