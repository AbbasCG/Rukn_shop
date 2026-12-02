<x-app-layout :title="__('ai_tools.blog.public_title')" :description="__('ai_tools.blog.public_intro')">
    <section class="section">
        <div class="container-x">
            <div class="max-w-2xl" data-reveal="up">
                <p class="eyebrow">{{ __('ai_tools.blog.eyebrow') }}</p>
                <h1 class="display-md mt-4">{{ __('ai_tools.blog.public_title') }}</h1>
                <p class="lead mt-4">{{ __('ai_tools.blog.public_intro') }}</p>
            </div>

            @if ($posts->count())
                <div class="mt-12 grid gap-6 sm:grid-cols-2 lg:grid-cols-3" data-reveal-stagger="80">
                    @foreach ($posts as $post)
                        <article class="group flex flex-col rounded-3xl bg-white p-6 shadow-soft ring-1 ring-primary-800/5 transition hover:-translate-y-0.5 hover:shadow-lift" data-reveal="up">
                            <time class="text-xs text-primary-800/50" datetime="{{ $post->published_at->toDateString() }}">{{ $post->published_at->copy()->locale(app()->getLocale())->isoFormat('D MMMM YYYY') }}</time>
                            <h2 class="mt-3 font-heading text-xl leading-snug text-primary-800">
                                <a href="{{ r('blog.show', $post) }}" class="after:absolute after:inset-0 focus:outline-none">{{ $post->text('title') }}</a>
                            </h2>
                            @if ($excerpt = $post->text('excerpt'))
                                <p class="mt-3 flex-1 text-sm leading-relaxed text-primary-800/70">{{ $excerpt }}</p>
                            @endif
                            <p class="mt-5 text-sm font-semibold text-accent-600">{{ __('ai_tools.blog.read_more') }} <span aria-hidden="true" class="inline-block rtl:-scale-x-100">→</span></p>
                        </article>
                    @endforeach
                </div>
                <div class="mt-10">{{ $posts->links() }}</div>
            @else
                <p class="mt-12 rounded-3xl bg-sand-100 p-8 text-center text-primary-800/60">{{ __('ai_tools.blog.empty') }}</p>
            @endif
        </div>
    </section>
</x-app-layout>
