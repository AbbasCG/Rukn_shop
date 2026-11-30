@php
    // Email clients ignore most CSS: layout uses tables and inline styles only.
    extract(\App\Support\MailTheme::vars($isRtl));
    $preheader = \Illuminate\Support\Str::limit(trim((string) ($paragraphs[0] ?? '')), 120);
@endphp
<x-mail.layout
    :is-rtl="$isRtl"
    :title="$subject"
    :preheader="$preheader"
    :eyebrow="__('newsletter.admin.title')"
    :heading="$subject">

    {{-- Campaign text --}}
    <tr>
        <td style="padding:32px 32px 0; text-align:{{ $start }};">
            @foreach ($paragraphs as $paragraph)
                <p style="margin:0 0 14px; font-size:15px; line-height:1.7; color:{{ $dark }};">{!! nl2br(e($paragraph)) !!}</p>
            @endforeach
        </td>
    </tr>

    @if ($products->isNotEmpty())
        {{-- Product cards: two per row; each card is an inline block, so on a
             narrow screen the second one wraps under the first. Outlook gets a
             fixed two-column table through the conditional comments. --}}
        <tr>
            <td style="padding:12px 24px 0; text-align:center; font-size:0;" dir="{{ $dir }}">
                @foreach ($products->chunk(2) as $row)
                    <!--[if mso]><table role="presentation" width="536" cellpadding="0" cellspacing="0" dir="{{ $dir }}"><tr><![endif]-->
                    @foreach ($row as $product)
                        @php
                            $images = $product->imageUrls();
                            [$min, $max] = $product->priceRange();
                            [$regularMin] = $product->regularPriceRange();
                            $url = route('products.show', ['locale' => $locale, 'product' => $product]);
                        @endphp
                        <!--[if mso]><td width="268" valign="top"><![endif]-->
                        <div style="display:inline-block; width:100%; max-width:268px; vertical-align:top;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" dir="{{ $dir }}">
                                <tr>
                                    <td style="padding:8px;">
                                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:{{ $panel }}; border:1px solid {{ $line }}; border-radius:14px;" dir="{{ $dir }}">
                                            @if ($images)
                                                <tr>
                                                    <td style="padding:10px 10px 0;">
                                                        <a href="{{ $url }}" style="text-decoration:none;">
                                                            <img src="{{ $images[0] }}" width="230" alt="{{ $product->name }}" style="display:block; width:100%; max-width:230px; height:auto; margin:0 auto; border:0; border-radius:10px; background:{{ $bg }};">
                                                        </a>
                                                    </td>
                                                </tr>
                                            @endif
                                            <tr>
                                                <td style="padding:12px 14px 14px; text-align:{{ $start }};">
                                                    <a href="{{ $url }}" style="text-decoration:none; color:{{ $dark }};">
                                                        <p style="margin:0; font-size:14px; line-height:1.4; font-weight:bold; color:{{ $dark }};" dir="auto">{{ $product->name }}</p>
                                                        <p style="margin:4px 0 0; font-size:14px; color:{{ $accent }}; font-weight:bold;">
                                                            {{ $min < $max ? __('product.price_from', ['price' => money($min)]) : money($min) }}
                                                            @if ($min < $regularMin)
                                                                <span style="color:{{ $muted }}; font-weight:normal; text-decoration:line-through;">&nbsp;{{ money($regularMin) }}</span>
                                                            @endif
                                                        </p>
                                                    </a>
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>
                        </div>
                        <!--[if mso]></td><![endif]-->
                    @endforeach
                    @if ($row->count() === 1)
                        {{-- Keep a lone card at half width in the desktop grid --}}
                        <div style="display:inline-block; width:100%; max-width:268px; vertical-align:top;"></div>
                        <!--[if mso]><td width="268"></td><![endif]-->
                    @endif
                    <!--[if mso]></tr></table><![endif]-->
                @endforeach
            </td>
        </tr>
    @endif

    {{-- Button --}}
    <tr>
        <td style="padding:24px 32px 0; text-align:{{ $start }};">
            <x-mail.button :href="$shopUrl">{{ __('newsletter.email.shop_button') }}</x-mail.button>
        </td>
    </tr>

    {{-- Why you get this + unsubscribe --}}
    <tr>
        <td style="padding:28px 32px 0; text-align:{{ $start }}; font-size:13px; line-height:1.6; color:{{ $muted }};">
            <p style="margin:0; padding-top:18px; border-top:1px solid {{ $line }};">{{ __('newsletter.email.why') }} <a href="{{ $unsubscribeUrl }}" style="color:{{ $muted }}; text-decoration:underline;">{{ __('newsletter.email.unsubscribe') }}</a></p>
        </td>
    </tr>
</x-mail.layout>
