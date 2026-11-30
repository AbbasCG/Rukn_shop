@php
    // Email clients ignore most CSS: layout uses tables and inline styles only.
    extract(\App\Support\MailTheme::vars($isRtl));
@endphp
<x-mail.layout
    :is-rtl="$isRtl"
    :title="__('newsletter.confirm_email.subject')"
    :preheader="__('newsletter.confirm_email.preheader')"
    :eyebrow="__('newsletter.admin.title')"
    :heading="__('newsletter.confirm_email.title')"
    :intro="__('newsletter.confirm_email.intro')">

    {{-- Button --}}
    <tr>
        <td style="padding:32px 32px 0; text-align:{{ $start }};">
            <x-mail.button :href="$confirmUrl">{{ __('newsletter.confirm_email.button') }}</x-mail.button>
        </td>
    </tr>

    {{-- Closing notes --}}
    <tr>
        <td style="padding:28px 32px 0; text-align:{{ $start }}; font-size:13px; line-height:1.6; color:{{ $muted }};">
            <p style="margin:0 0 8px;">{{ __('newsletter.confirm_email.not_you') }}</p>
            <p style="margin:0; font-family:{{ $headingFont }}; font-size:15px; color:{{ $dark }};">{{ __('email.order.thanks') }}</p>
        </td>
    </tr>
</x-mail.layout>
