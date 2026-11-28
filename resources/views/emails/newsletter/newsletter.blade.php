@php
    // Same visual language as the other shop emails; tables + inline styles only.
    $dir = $isRtl ? 'rtl' : 'ltr';
    $start = $isRtl ? 'right' : 'left';
    $font = $isRtl
        ? "Tahoma, 'Segoe UI', Arial, sans-serif"
        : "-apple-system, 'Segoe UI', Helvetica, Arial, sans-serif";
    $dark = '#1F1D20';
    $muted = '#6B5F4E';
    $line = '#EDE8DD';
    $bg = '#F9F6F0';
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ $dir }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>{{ $subject }}</title>
</head>
<body style="margin:0; padding:0; background:{{ $bg }}; font-family:{{ $font }}; color:{{ $dark }};">

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:{{ $bg }};" dir="{{ $dir }}">
        <tr>
            <td align="center" style="padding:32px 16px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px; background:#FFFFFF; border-radius:16px; overflow:hidden;" dir="{{ $dir }}">
                    <tr>
                        <td style="background:{{ $dark }}; padding:24px 32px; text-align:{{ $start }};">
                            <span style="font-size:24px; font-weight:bold; color:#FDFBF8;">{{ $isRtl ? 'ركن' : 'Rukn' }}</span>
                        </td>
                    </tr>

                    <tr>
                        <td style="padding:32px 32px 8px; text-align:{{ $start }};">
                            <p style="margin:0 0 16px; font-size:20px; font-weight:bold;">{{ $subject }}</p>
                            @foreach ($paragraphs as $paragraph)
                                <p style="margin:0 0 12px; font-size:15px; line-height:1.7; color:{{ $dark }};">{!! nl2br(e($paragraph)) !!}</p>
                            @endforeach
                        </td>
                    </tr>

                    @if ($products->isNotEmpty())
                        <tr>
                            <td style="padding:12px 32px 0;">
                                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" dir="{{ $dir }}">
                                    @foreach ($products->chunk(2) as $row)
                                        <tr>
                                            @foreach ($row as $product)
                                                @php
                                                    $images = $product->imageUrls();
                                                    [$min, $max] = $product->priceRange();
                                                    [$regularMin] = $product->regularPriceRange();
                                                    $url = route('products.show', ['locale' => $locale, 'product' => $product]);
                                                @endphp
                                                <td width="50%" valign="top" style="padding:8px; text-align:{{ $start }};">
                                                    <a href="{{ $url }}" style="text-decoration:none; color:{{ $dark }};">
                                                        @if ($images)
                                                            <img src="{{ $images[0] }}" width="252" alt="{{ $product->name }}" style="display:block; width:100%; max-width:252px; height:auto; border-radius:10px; background:{{ $bg }};">
                                                        @endif
                                                        <p style="margin:8px 0 0; font-size:14px; font-weight:bold;" dir="auto">{{ $product->name }}</p>
                                                        <p style="margin:2px 0 0; font-size:14px;">
                                                            {{ $min < $max ? __('product.price_from', ['price' => money($min)]) : money($min) }}
                                                            @if ($min < $regularMin)
                                                                <span style="color:{{ $muted }}; text-decoration:line-through; margin-inline-start:6px;">{{ money($regularMin) }}</span>
                                                            @endif
                                                        </p>
                                                    </a>
                                                </td>
                                            @endforeach
                                            @if ($row->count() === 1)<td width="50%"></td>@endif
                                        </tr>
                                    @endforeach
                                </table>
                            </td>
                        </tr>
                    @endif

                    <tr>
                        <td style="padding:24px 32px 0; text-align:{{ $start }};">
                            <a href="{{ $shopUrl }}" style="display:inline-block; background:{{ $dark }}; color:#FFFFFF; text-decoration:none; font-size:15px; font-weight:bold; padding:14px 28px; border-radius:10px;">{{ __('newsletter.email.shop_button') }}</a>
                        </td>
                    </tr>

                    <tr>
                        <td style="padding:32px; text-align:{{ $start }}; font-size:13px; line-height:1.6; color:{{ $muted }};">
                            <p style="margin:0;">{{ __('newsletter.email.why') }} <a href="{{ $unsubscribeUrl }}" style="color:{{ $muted }};">{{ __('newsletter.email.unsubscribe') }}</a></p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
