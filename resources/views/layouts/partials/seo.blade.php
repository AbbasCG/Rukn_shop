{{--
    Title, description, canonical, hreflang, Open Graph and Twitter tags.
    Expects (all optional): $title, $description, $image, $type, $noindex.
--}}
@php
    $siteName = __('seo.site_name');
    $pageTitle = filled($title ?? null) ? $title . ' – ' . $siteName : __('seo.home_title');
    $pageDescription = \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/u', ' ', strip_tags($description ?? policy_text('seo.default_description')))), 160, '…');
    // Link previews (WhatsApp, Facebook, LinkedIn, X…) need a raster image; an SVG
    // placeholder falls back to the shop's own 1200x630 card in the page language.
    $customImage = filled($image ?? null) && ! str_ends_with(strtolower(parse_url($image, PHP_URL_PATH) ?? ''), '.svg');
    $ogLocale = in_array(app()->getLocale(), ['nl', 'en', 'ar'], true) ? app()->getLocale() : 'nl';
    $pageImage = $customImage ? $image : asset("images/og/og-{$ogLocale}.jpg");
    $ogTitle = filled($title ?? null) ? $title : __('seo.home_title');
    $locales = config('app.supported_locales', ['nl', 'en', 'ar']);
    $ogLocales = ['nl' => 'nl_NL', 'en' => 'en_GB', 'ar' => 'ar_AR'];

    // x-default points at Dutch, like the redirect from "/".
    // Canonical: drop sorting, price filters and search, but keep the parameters
    // that change the content (a category page, a later page of results).
    $kept = array_filter([
        'category' => request()->query('category'),
        'page' => (int) request()->query('page', 1) > 1 ? (int) request()->query('page') : null,
    ], fn ($value) => is_scalar($value) && $value !== '');
    $pageQuery = $kept ? '?' . http_build_query($kept) : '';
    $canonical = url()->current() . $pageQuery;
    $robots = ($noindex ?? false) || filled(request()->query('q')) ? 'noindex, follow' : 'index, follow';
@endphp
<title>{{ $pageTitle }}</title>
<meta name="description" content="{{ $pageDescription }}">
<meta name="robots" content="{{ $robots }}">
<link rel="canonical" href="{{ $canonical }}">

@unless ($noindex ?? false)
    @foreach ($locales as $locale)
        <link rel="alternate" hreflang="{{ $locale }}" href="{{ url(localizePath($locale)) . $pageQuery }}">
    @endforeach
    <link rel="alternate" hreflang="x-default" href="{{ url(localizePath('nl')) . $pageQuery }}">
@endunless

<meta property="og:site_name" content="{{ $siteName }}">
<meta property="og:type" content="{{ $type ?? 'website' }}">
<meta property="og:title" content="{{ $ogTitle }}">
<meta property="og:description" content="{{ $pageDescription }}">
<meta property="og:url" content="{{ $canonical }}">
<meta property="og:image" content="{{ $pageImage }}">
@if (str_starts_with($pageImage, 'https://'))
    <meta property="og:image:secure_url" content="{{ $pageImage }}">
@endif
@unless ($customImage)
    <meta property="og:image:type" content="image/jpeg">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
@endunless
<meta property="og:image:alt" content="{{ $ogTitle }}">
<meta property="og:locale" content="{{ $ogLocales[app()->getLocale()] ?? 'nl_NL' }}">
@foreach ($locales as $locale)
    @if ($locale !== app()->getLocale())
        <meta property="og:locale:alternate" content="{{ $ogLocales[$locale] }}">
    @endif
@endforeach
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $ogTitle }}">
<meta name="twitter:description" content="{{ $pageDescription }}">
<meta name="twitter:image" content="{{ $pageImage }}">
<meta name="twitter:image:alt" content="{{ $ogTitle }}">

{{-- The shop's logo for search results and rich previews (home page only). --}}
@if (request()->routeIs('home'))
<script type="application/ld+json">{!! json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'Organization',
    'name' => $siteName,
    'url' => url('/'),
    'logo' => asset('images/icon-512.png'),
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endif
