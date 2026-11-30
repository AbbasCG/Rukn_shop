@php
    /** @var \Illuminate\Support\Collection<int, \App\Models\SizeGuideRow> $rows */
    $finderRows = $rows->map(fn ($row) => [
        'size' => (string) $row->size,
        'cm' => $row->lengthCm(),
        'min' => (int) $row->height_min,
        'max' => (int) $row->height_max,
    ])->values();
    $minHeight = $rows->min('height_min');
    $maxHeight = $rows->max('height_max');
@endphp
<x-app-layout :title="__('pages.size.seo_title')" :description="__('pages.size.seo_description')">
    {{-- Hero --}}
    <section class="relative isolate overflow-hidden bg-sand-100">
        <div class="absolute inset-0 -z-10 pattern-star opacity-60" aria-hidden="true"></div>
        <div class="absolute -end-24 -top-16 -z-10 h-80 w-80 rounded-full bg-oud-300/30 blur-3xl" aria-hidden="true"></div>
        <div class="grain" aria-hidden="true"></div>
        <div class="container-x section-tight">
            <div class="max-w-3xl space-y-5 text-start">
                <p class="eyebrow" data-reveal="up">{{ __('pages.size.eyebrow') }}</p>
                <h1 class="display-lg" data-split>{{ __('size_guide.title') }}</h1>
                <p class="lead" data-reveal="up" data-reveal-delay="150">{{ __('size_guide.intro') }}</p>
            </div>
        </div>
    </section>

    @if ($rows->isEmpty())
        <section class="section-tight">
            <div class="container-x">
                <div class="card mx-auto max-w-xl p-10 text-center" data-reveal="up">
                    <svg class="mx-auto h-12 w-12 text-oud-400" fill="none" stroke="currentColor" stroke-width="1.4" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 17l14-14 4 4L7 21H3zM7 13l2 2M10 10l2 2M13 7l2 2"/></svg>
                    <h2 class="mt-5 font-heading text-2xl text-primary-800">{{ __('pages.size.empty_title') }}</h2>
                    <p class="mt-2 text-primary-800/70">{{ __('pages.size.empty_text') }}</p>
                    <a href="{{ r('contact') }}" class="btn-primary mt-6">{{ __('footer.links.contact') }}</a>
                </div>
            </div>
        </section>
    @else
        {{-- Finder + table --}}
        <section class="section-tight">
            <div class="container-x grid gap-10 lg:grid-cols-12 lg:gap-14">
                {{-- Height → size finder --}}
                <div class="min-w-0 lg:col-span-5" data-reveal="start"
                     x-data="{
                        rows: @js($finderRows),
                        height: '',
                        get value() { const h = parseInt(this.height, 10); return Number.isFinite(h) ? h : null; },
                        get match() {
                            const h = this.value;
                            if (h === null || h < 100 || h > 220) return null;
                            const exact = this.rows.filter((r) => h >= r.min && h <= r.max);
                            if (exact.length) return { row: exact[exact.length - 1], note: exact.length > 1 ? 'between' : 'exact' };
                            const nearest = [...this.rows].sort((a, b) => Math.min(Math.abs(h - a.min), Math.abs(h - a.max)) - Math.min(Math.abs(h - b.min), Math.abs(h - b.max)))[0];
                            return { row: nearest, note: h < {{ (int) $minHeight }} ? 'below' : (h > {{ (int) $maxHeight }} ? 'above' : 'nearest') };
                        },
                     }">
                    <div class="relative overflow-hidden rounded-5xl bg-primary-800 p-7 text-primary-50 shadow-lift sm:p-10 lg:sticky lg:top-28">
                        <div class="absolute inset-0 pattern-star opacity-25" aria-hidden="true"></div>
                        <div class="grain" aria-hidden="true"></div>
                        <div class="relative space-y-6 text-start">
                            <div>
                                <p class="eyebrow text-oud-300">{{ __('pages.size.finder_eyebrow') }}</p>
                                <h2 class="mt-3 font-heading text-3xl text-white">{{ __('pages.size.finder_title') }}</h2>
                                <p class="mt-2 text-sm text-primary-50/70">{{ __('pages.size.finder_text') }}</p>
                            </div>

                            <div>
                                <label for="size-finder-height" class="mb-2 block text-sm font-medium text-primary-50/80">{{ __('size_guide.height') }}</label>
                                <div class="relative">
                                    <input id="size-finder-height" type="number" inputmode="numeric" min="100" max="220" step="1" x-model="height"
                                           placeholder="{{ __('pages.size.finder_placeholder') }}"
                                           class="field h-14 pe-14 ps-5 text-lg"
                                           aria-describedby="size-finder-result">
                                    <span class="pointer-events-none absolute end-5 top-1/2 -translate-y-1/2 text-sm text-primary-800/50">cm</span>
                                </div>
                            </div>

                            <div id="size-finder-result" aria-live="polite" class="min-h-[7.5rem] rounded-3xl border border-white/10 bg-white/5 p-5">
                                <template x-if="match">
                                    <div class="flex items-center gap-5">
                                        <div class="flex h-20 w-20 flex-shrink-0 flex-col items-center justify-center rounded-2xl bg-accent-400 text-white shadow-glow">
                                            <span class="font-heading text-3xl leading-none" dir="ltr" x-text="match.row.size + '&quot;'"></span>
                                        </div>
                                        <div class="space-y-1">
                                            <p class="text-sm text-primary-50/60">{{ __('pages.size.finder_result') }}</p>
                                            <p class="font-heading text-xl text-white">
                                                {{ __('size_guide.size') }} <bdi dir="ltr" x-text="match.row.size"></bdi>
                                                <template x-if="match.row.cm"><span class="text-primary-50/60">· <bdi dir="ltr" x-text="match.row.cm + ' cm'"></bdi></span></template>
                                            </p>
                                            <p class="text-xs text-primary-50/60" x-show="match.note === 'between'">{{ __('size_guide.between') }}</p>
                                            <p class="text-xs text-primary-50/60" x-show="match.note === 'below'">{{ __('pages.size.finder_below') }}</p>
                                            <p class="text-xs text-primary-50/60" x-show="match.note === 'above'">{{ __('pages.size.finder_above') }}</p>
                                            <p class="text-xs text-primary-50/60" x-show="match.note === 'nearest'">{{ __('pages.size.finder_nearest') }}</p>
                                        </div>
                                    </div>
                                </template>
                                <p x-show="!match" class="text-sm text-primary-50/60">{{ __('pages.size.finder_empty') }}</p>
                            </div>

                            <a href="{{ r('products.index') }}" class="btn-light w-full">{{ __('pages.size.shop_abayas') }}</a>
                        </div>
                    </div>
                </div>

                {{-- Table --}}
                <div class="min-w-0 space-y-6 lg:col-span-7" data-reveal="end">
                    <div class="card overflow-x-auto">
                        <table class="w-full text-sm md:text-base">
                            <caption class="sr-only">{{ __('size_guide.title') }}</caption>
                            <thead class="bg-sand-100 text-primary-800/70">
                                <tr>
                                    <th scope="col" class="px-5 py-4 text-start font-semibold sm:px-6">{{ __('size_guide.size') }}</th>
                                    <th scope="col" class="px-5 py-4 text-start font-semibold sm:px-6">{{ __('size_guide.length_cm') }}</th>
                                    <th scope="col" class="px-5 py-4 text-start font-semibold sm:px-6">{{ __('size_guide.height') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($rows as $row)
                                    <tr class="border-t border-primary-800/10 transition-colors hover:bg-sand-50">
                                        <th scope="row" class="px-5 py-4 text-start font-heading text-lg text-primary-800 sm:px-6"><bdi dir="ltr">{{ $row->size }}"</bdi></th>
                                        <td class="px-5 py-4 text-primary-800/80 sm:px-6"><bdi dir="ltr">{{ $row->lengthCm() ? $row->lengthCm() . ' cm' : '—' }}</bdi></td>
                                        <td class="px-5 py-4 text-primary-800/80 sm:px-6"><bdi dir="ltr">{{ $row->height_min }}–{{ $row->height_max }} cm</bdi></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <p class="text-sm text-primary-800/60 text-start">{{ __('size_guide.between') }}</p>
                </div>
            </div>
        </section>
    @endif

    {{-- How to measure, with illustration --}}
    <section class="section relative overflow-hidden bg-sand-100">
        <div class="absolute inset-0 pattern-star opacity-40" aria-hidden="true"></div>
        <div class="container-x relative grid items-center gap-12 md:grid-cols-2 lg:gap-20">
            <figure class="relative mx-auto w-full max-w-sm" data-reveal="zoom">
                <div class="arch-mask absolute inset-x-6 bottom-0 top-8 -z-0 bg-gradient-to-b from-white to-sand-200 shadow-soft" aria-hidden="true"></div>
                <svg class="relative w-full" viewBox="0 0 260 380" fill="none" role="img" aria-labelledby="abaya-figure-title">
                    <title id="abaya-figure-title">{{ __('pages.size.figure_alt') }}</title>
                    {{-- Abaya silhouette --}}
                    <path d="M112 48c4 8 12 12 18 12s14-4 18-12l26 10c10 4 16 12 18 22l16 92c1 6-3 11-9 11h-8l10 160c0 6-4 9-10 9H76c-6 0-10-3-10-9l10-160h-8c-6 0-10-5-9-11l16-92c2-10 8-18 18-22z"
                          fill="#1F1D20"/>
                    <path d="M130 60v300" stroke="#B08D57" stroke-opacity=".5" stroke-width="1.2" stroke-dasharray="3 5"/>
                    <path d="M76 183h108" stroke="#FBF8F3" stroke-opacity=".12" stroke-width="1"/>
                    <path d="M112 48c4 8 12 12 18 12s14-4 18-12" stroke="#CDA66B" stroke-width="2"/>
                    {{-- Sleeve trims --}}
                    <path d="M59 184h18M183 184h18" stroke="#CDA66B" stroke-width="2" stroke-linecap="round"/>
                    {{-- Hem trim --}}
                    <path d="M68 352h124" stroke="#CDA66B" stroke-width="2" stroke-linecap="round"/>
                    {{-- Length marker: shoulder to hem --}}
                    <g stroke="#D86945" stroke-width="2" stroke-linecap="round">
                        <path d="M224 50v302"/>
                        <path d="M216 50h16M216 352h16"/>
                        <path d="M219 58l5-8 5 8M219 344l5 8 5-8"/>
                    </g>
                    <path d="M150 50h66" stroke="#D86945" stroke-opacity=".45" stroke-dasharray="2 4"/>
                    <path d="M194 352h22" stroke="#D86945" stroke-opacity=".45" stroke-dasharray="2 4"/>
                    <circle cx="150" cy="50" r="4" fill="#D86945"/>
                    <rect x="196" y="190" width="56" height="22" rx="11" fill="#D86945"/>
                    <text x="224" y="205" text-anchor="middle" font-size="11" font-family="sans-serif" fill="#fff" direction="ltr">{{ __('pages.size.figure_label') }}</text>
                </svg>
                <figcaption class="mt-4 text-center text-sm text-primary-800/60">{{ __('pages.size.figure_caption') }}</figcaption>
            </figure>

            <div class="space-y-6 text-start" data-reveal="end">
                <p class="eyebrow">{{ __('pages.size.how_eyebrow') }}</p>
                <h2 class="display-md">{{ __('size_guide.how_title') }}</h2>
                <ol class="space-y-5">
                    @foreach (['how_1', 'how_2', 'how_3'] as $i => $step)
                        <li class="flex gap-5">
                            <span class="inline-flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-full bg-primary-800 font-heading text-oud-300">{{ $i + 1 }}</span>
                            <p class="pt-2 leading-relaxed text-primary-800/80">{{ __("size_guide.$step") }}</p>
                        </li>
                    @endforeach
                </ol>
                <div class="rounded-3xl border border-oud-300/40 bg-white/70 p-5 text-sm leading-relaxed text-primary-800/75">
                    <p class="font-semibold text-primary-800">{{ __('pages.size.tip_title') }}</p>
                    <p class="mt-1">{{ __('pages.size.tip_text') }}</p>
                </div>
                <div class="flex flex-wrap gap-3 pt-2">
                    <a href="{{ r('products.index') }}" class="btn-accent btn-shine" data-magnetic>{{ __('pages.size.shop_abayas') }}</a>
                    <a href="{{ r('contact') }}" class="btn-secondary">{{ __('pages.size.ask_us') }}</a>
                </div>
            </div>
        </div>
    </section>
</x-app-layout>
