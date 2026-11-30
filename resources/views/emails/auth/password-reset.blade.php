@php
    // Email clients ignore most CSS: layout uses tables and inline styles only.
    extract(\App\Support\MailTheme::vars($isRtl));
@endphp
<x-mail.layout
    :is-rtl="$isRtl"
    :title="__('email.password_reset.subject')"
    :preheader="__('email.password_reset.preheader', ['minutes' => $minutes])"
    :eyebrow="__('email.layout_b.security_eyebrow')"
    :heading="__('email.order.greeting', ['name' => $user->name])"
    :intro="__('email.password_reset.intro')">

    {{-- Button + expiry --}}
    <tr>
        <td style="padding:32px 32px 0; text-align:{{ $start }};">
            <x-mail.button :href="$resetUrl">{{ __('email.password_reset.action') }}</x-mail.button>
            <p style="margin:16px 0 0; font-size:14px; line-height:1.6; color:{{ $muted }};">
                <span style="color:{{ $gold }};">&#9670;</span>&nbsp; {{ __('email.password_reset.expires', ['minutes' => $minutes]) }}
            </p>
        </td>
    </tr>

    {{-- Fallback link --}}
    <tr>
        <td style="padding:24px 32px 0;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:{{ $panel }}; border:1px solid {{ $line }}; border-radius:14px;" dir="{{ $dir }}">
                <tr>
                    <td style="padding:16px 18px; text-align:{{ $start }}; font-size:13px; line-height:1.6; color:{{ $muted }};">
                        <p style="margin:0 0 6px;">{{ __('email.password_reset.button_trouble') }}</p>
                        <p style="margin:0; word-break:break-all; text-align:left;" dir="ltr"><a href="{{ $resetUrl }}" style="color:{{ $dark }};">{{ $resetUrl }}</a></p>
                    </td>
                </tr>
            </table>
        </td>
    </tr>

    {{-- Closing notes --}}
    <tr>
        <td style="padding:28px 32px 0; text-align:{{ $start }}; font-size:13px; line-height:1.6; color:{{ $muted }};">
            <p style="margin:0 0 8px;">{{ __('email.password_reset.not_you') }}</p>
            <p style="margin:0 0 8px;">{{ __('email.order.questions', ['email' => config('shop.contact_email')]) }}</p>
            <p style="margin:0; font-family:{{ $headingFont }}; font-size:15px; color:{{ $dark }};">{{ __('email.welcome.thanks') }}</p>
        </td>
    </tr>
</x-mail.layout>
