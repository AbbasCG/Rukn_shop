@props([
    'isRtl' => false,
    'title' => '',
    'preheader' => '',
    'eyebrow' => null,
    'heading' => null,
    'intro' => null,
    // Staff emails (new order, contact form) skip the shop links in the footer.
    'internal' => false,
])
@php
    extract(\App\Support\MailTheme::vars($isRtl));
    $locale = app()->getLocale();
    $home = route('home', ['locale' => $locale]);
    $links = [
        __('home.nav_shop') => route('products.index', ['locale' => $locale]),
        __('home.nav_contact') => route('contact', ['locale' => $locale]),
        __('footer.links.faq') => route('faq', ['locale' => $locale]),
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $dir }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <meta name="supported-color-schemes" content="light">
    <title>{{ $title }}</title>
</head>
<body style="margin:0; padding:0; background:{{ $bg }}; font-family:{{ $font }}; color:{{ $dark }}; -webkit-text-size-adjust:100%;">
    {{-- Preview text shown next to the subject in the inbox --}}
    <div style="display:none; max-height:0; overflow:hidden; opacity:0;">{{ $preheader }}</div>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:{{ $bg }};" dir="{{ $dir }}">
        <tr>
            <td align="center" style="padding:32px 12px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;" dir="{{ $dir }}">

                    {{-- Wordmark --}}
                    <tr>
                        <td style="padding:0 8px 16px; text-align:center;">
                            <a href="{{ $home }}" style="text-decoration:none; color:{{ $dark }};">
                                <span style="font-family:{{ $headingFont }}; font-size:22px; font-weight:bold; letter-spacing:{{ $isRtl ? '0' : '3px' }};">{{ $isRtl ? 'ركن' : 'RUKN' }}</span>
                                <span style="color:{{ $gold }}; font-size:14px;">&nbsp;&#10022;&nbsp;</span>
                                <span style="font-size:12px; color:{{ $muted }};">{{ $isRtl ? 'Rukn' : 'ركن' }}</span>
                            </a>
                        </td>
                    </tr>

                    <tr>
                        <td style="background:#FFFFFF; border-radius:20px;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" dir="{{ $dir }}">
                                @if ($heading)
                                    {{-- Headline band --}}
                                    <tr>
                                        <td style="background:{{ $dark }}; padding:36px 32px 32px; text-align:{{ $start }}; border-radius:20px 20px 0 0;">
                                            @if ($eyebrow)
                                                <p style="margin:0 0 10px; font-size:12px; font-weight:bold; letter-spacing:{{ $isRtl ? '0' : '2px' }}; text-transform:uppercase; color:{{ $goldLight }};">{{ $eyebrow }}</p>
                                            @endif
                                            <h1 style="margin:0; font-family:{{ $headingFont }}; font-size:26px; line-height:1.3; font-weight:bold; color:#FFFFFF;">{{ $heading }}</h1>
                                            @if ($intro)
                                                <p style="margin:12px 0 0; font-size:15px; line-height:1.7; color:#D9D2C4;">{{ $intro }}</p>
                                            @endif
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style="height:4px; line-height:4px; font-size:0; background:{{ $gold }};">&nbsp;</td>
                                    </tr>
                                @endif

                                {{ $slot }}

                                <tr><td style="height:32px; line-height:32px; font-size:0;">&nbsp;</td></tr>
                            </table>
                        </td>
                    </tr>

                    {{-- Footer --}}
                    <tr>
                        <td style="padding:24px 16px 0; text-align:center; font-size:12px; line-height:1.7; color:{{ $muted }};">
                            @unless ($internal)
                                <p style="margin:0 0 10px;">
                                    @foreach ($links as $label => $url)
                                        <a href="{{ $url }}" style="color:{{ $dark }}; text-decoration:none; font-weight:bold;">{{ $label }}</a>@if (!$loop->last)<span style="color:{{ $gold }};">&nbsp;&nbsp;&#183;&nbsp;&nbsp;</span>@endif
                                    @endforeach
                                </p>
                                <p style="margin:0 0 6px; font-family:{{ $headingFont }}; font-size:14px; color:{{ $dark }};">{{ __('ui.footer.tagline') }}</p>
                            @endunless
                            {{ $footer ?? '' }}
                            <p style="margin:0;">{{ __('footer.copyright', ['year' => date('Y')]) }}</p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
