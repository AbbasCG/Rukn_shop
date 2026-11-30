@php
    // Email clients ignore most CSS: layout uses tables and inline styles only.
    extract(\App\Support\MailTheme::vars($isRtl));
@endphp
<x-mail.layout
    :is-rtl="$isRtl"
    :title="__('two_factor.email.subject', ['code' => $code])"
    :preheader="__('two_factor.email.preheader', ['minutes' => $minutes])"
    :eyebrow="__('email.layout_b.security_eyebrow')"
    :heading="__('email.order.greeting', ['name' => $user->name])"
    :intro="__('two_factor.email.intro')">

    {{-- The code --}}
    <tr>
        <td style="padding:32px 32px 0;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:{{ $panel }}; border:1px solid {{ $line }}; border-radius:14px;" dir="{{ $dir }}">
                <tr>
                    <td style="padding:24px 18px; text-align:center;">
                        <p style="margin:0 0 10px; font-size:12px; font-weight:bold; letter-spacing:{{ $isRtl ? '0' : '1px' }}; text-transform:uppercase; color:{{ $gold }};">{{ __('email.layout_b.login_code') }}</p>
                        <p dir="ltr" style="margin:0; font-family:'Courier New', Courier, monospace; font-size:36px; line-height:1.2; font-weight:bold; letter-spacing:10px; color:{{ $dark }};">{{ $code }}</p>
                    </td>
                </tr>
            </table>
            <p style="margin:16px 0 0; text-align:center; font-size:14px; line-height:1.6; color:{{ $muted }};">{{ __('two_factor.email.expires', ['minutes' => $minutes]) }}</p>
        </td>
    </tr>

    {{-- Closing notes --}}
    <tr>
        <td style="padding:28px 32px 0; text-align:{{ $start }}; font-size:13px; line-height:1.6; color:{{ $muted }};">
            <p style="margin:0 0 8px;">{{ __('two_factor.email.not_you') }}</p>
            <p style="margin:0 0 8px;">{{ __('email.order.questions', ['email' => config('shop.contact_email')]) }}</p>
            <p style="margin:0; font-family:{{ $headingFont }}; font-size:15px; color:{{ $dark }};">{{ __('email.welcome.thanks') }}</p>
        </td>
    </tr>
</x-mail.layout>
