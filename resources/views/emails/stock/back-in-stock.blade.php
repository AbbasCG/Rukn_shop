@php
    // Email clients ignore most CSS: layout uses tables and inline styles only.
    extract(\App\Support\MailTheme::vars($isRtl));
@endphp
<x-mail.layout
    :is-rtl="$isRtl"
    :title="__('email.back_in_stock.subject', ['product' => $product->name])"
    :preheader="__('email.back_in_stock.preheader')"
    :heading="__('email.back_in_stock.title')"
    :intro="__('email.back_in_stock.intro')">

    {{-- Product card --}}
    <tr>
        <td style="padding:28px 32px 0;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:{{ $panel }}; border:1px solid {{ $line }}; border-radius:14px;" dir="{{ $dir }}">
                <tr>
                    <td width="124" style="padding:16px; padding-{{ $end }}:0; vertical-align:middle;">
                        <a href="{{ $productUrl }}" style="text-decoration:none;">
                            <img src="{{ $imageUrl }}" width="108" height="135" alt="" style="display:block; width:108px; height:135px; object-fit:cover; border-radius:10px; background:{{ $bg }};">
                        </a>
                    </td>
                    <td style="padding:16px 18px; text-align:{{ $start }}; vertical-align:middle;">
                        <p style="margin:0; font-family:{{ $headingFont }}; font-size:18px; line-height:1.35; font-weight:bold; color:{{ $dark }};" dir="auto">{{ $product->name }}</p>
                        @if ($label)
                            <p style="margin:6px 0 0; font-size:14px; color:{{ $muted }};" dir="auto">{{ $label }}</p>
                        @endif
                        <p style="margin:12px 0 0; font-size:17px; font-weight:bold; color:{{ $accent }};">{{ money($price) }}</p>
                    </td>
                </tr>
            </table>
        </td>
    </tr>

    <tr>
        <td style="padding:28px 32px 0; text-align:{{ $start }};">
            <x-mail.button :href="$productUrl">{{ __('email.back_in_stock.button') }}</x-mail.button>
            <p style="margin:16px 0 0; font-size:13px; line-height:1.6; color:{{ $muted }};">{{ __('email.back_in_stock.note') }}</p>
        </td>
    </tr>

    {{-- Closing notes --}}
    <tr>
        <td style="padding:28px 32px 0; text-align:{{ $start }}; font-size:13px; line-height:1.6; color:{{ $muted }};">
            <p style="margin:0 0 8px;">{{ __('email.back_in_stock.why') }}</p>
            <p style="margin:0; font-family:{{ $headingFont }}; font-size:15px; color:{{ $dark }};">{{ __('email.order.thanks') }}</p>
        </td>
    </tr>
</x-mail.layout>
