@php
    $title = $post->text('title');
    $excerpt = $post->text('excerpt');
@endphp
<x-app-layout :title="$title" :description="$excerpt ?: \Illuminate\Support\Str::limit(strip_tags($post->text('body')), 155)" type="article" :noindex="! $post->isPublished()">
    @push('structured-data')
        <script type="application/ld+json">{!! json_encode([
            '@context' => 'https://schema.org',
            '@type' => 'BlogPosting',
            'headline' => $title,
            'description' => $excerpt ?: null,
            'datePublished' => $post->published_at?->toIso8601String(),
            'dateModified' => $post->updated_at?->toIso8601String(),
            'inLanguage' => app()->getLocale(),
            'mainEntityOfPage' => r('blog.show', $post),
            'publisher' => ['@type' => 'Organization', 'name' => 'Rukn'],
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
    @endpush

    <article class="section">
        <div class="container-x max-w-3xl">
            <a href="{{ r('blog.index') }}" class="inline-flex items-center gap-1.5 text-sm text-primary-800/60 hover:text-primary-800">
                <span aria-hidden="true" class="inline-block rtl:-scale-x-100">←</span> {{ __('ai_tools.blog.public_title') }}
            </a>
            @unless ($post->isPublished())
                <p class="mt-4 rounded-2xl bg-amber-50 px-4 py-3 text-sm text-amber-900">{{ __('ai_tools.blog.draft_preview') }}</p>
            @endunless
            <header class="mt-6">
                <h1 class="display-md">{{ $title }}</h1>
                <p class="mt-4 text-sm text-primary-800/55">
                    @if ($post->published_at)
                        <time datetime="{{ $post->published_at->toDateString() }}">{{ $post->published_at->copy()->locale(app()->getLocale())->isoFormat('D MMMM YYYY') }}</time>
                        <span aria-hidden="true">·</span>
                    @endif
                    {{ trans_choice('ai_tools.blog.minutes', $post->readingMinutes(), ['count' => $post->readingMinutes()]) }}
                </p>
                @if ($excerpt)
                    <p class="lead mt-6">{{ $excerpt }}</p>
                @endif
            </header>

            <div class="blog-body mt-10 space-y-5 text-[17px] leading-8 text-primary-800/85 [&_h2]:mt-10 [&_h2]:font-heading [&_h2]:text-2xl [&_h2]:text-primary-800 [&_li]:ms-5 [&_li]:list-disc [&_ul]:space-y-2">
                {{ $post->bodyHtml() }}
            </div>
        </div>
    </article>

    @if ($products->count())
        <section class="section-tight bg-sand-100" aria-labelledby="blog-products">
            <div class="container-x">
                <h2 id="blog-products" class="mb-8 font-heading text-3xl text-primary-800">{{ __('ai_tools.blog.shop_the_article') }}</h2>
                <div class="grid grid-cols-2 gap-x-4 gap-y-10 lg:grid-cols-4">
                    @foreach ($products as $product)
                        <x-product-card :product="$product" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @if ($more->count())
        <section class="section-tight">
            <div class="container-x">
                <h2 class="mb-8 font-heading text-3xl text-primary-800">{{ __('ai_tools.blog.more') }}</h2>
                <ul class="grid gap-4 md:grid-cols-3">
                    @foreach ($more as $other)
                        <li><a href="{{ r('blog.show', $other) }}" class="block rounded-3xl bg-white p-5 font-semibold text-primary-800 shadow-soft hover:text-accent-600">{{ $other->text('title') }}</a></li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif
</x-app-layout>
