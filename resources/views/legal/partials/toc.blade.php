{{--
    Table of contents for a legal page: a collapsible list on mobile, sticky
    on desktop, highlighting the section in view. Expects: $sections (id => title).
--}}
<aside class="min-w-0 lg:col-span-4 xl:col-span-3 print-hide"
       x-data="{ active: @js(array_key_first($sections)), openToc: false }"
       x-init="
           const observer = new IntersectionObserver((entries) => {
               entries.forEach((entry) => { if (entry.isIntersecting) active = entry.target.id; });
           }, { rootMargin: '-20% 0px -70% 0px' });
           @js(array_keys($sections)).forEach((id) => { const el = document.getElementById(id); if (el) observer.observe(el); });
       ">
    <nav class="card p-5 lg:sticky lg:top-28" aria-labelledby="legal-toc-title">
        <button type="button" class="flex w-full items-center justify-between gap-3 text-start lg:pointer-events-none"
                @click="openToc = !openToc" :aria-expanded="openToc.toString()" aria-controls="legal-toc-list">
            <span id="legal-toc-title" class="text-xs font-semibold uppercase tracking-[0.18em] text-primary-800/60 rtl:tracking-normal">{{ __('legal.toc_title') }}</span>
            <svg class="h-4 w-4 text-primary-800/50 transition-transform lg:hidden" :class="openToc ? 'rotate-180' : ''" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6"/></svg>
        </button>
        <ol id="legal-toc-list" class="mt-4 hidden space-y-1 lg:block" :class="openToc ? '!block' : ''">
            @foreach ($sections as $id => $label)
                <li>
                    <a href="#{{ $id }}" @click="openToc = false"
                       class="block rounded-xl border-s-2 px-3 py-2 text-sm leading-snug transition"
                       :class="active === '{{ $id }}' ? 'border-accent-400 bg-sand-100 font-semibold text-primary-800' : 'border-transparent text-primary-800/65 hover:bg-sand-50 hover:text-primary-800'">{{ $label }}</a>
                </li>
            @endforeach
        </ol>
    </nav>
</aside>
