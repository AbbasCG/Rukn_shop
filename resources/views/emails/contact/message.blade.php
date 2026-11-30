@php
    // Email clients ignore most CSS: layout uses tables and inline styles only.
    extract(\App\Support\MailTheme::vars($isRtl));
    $languages = ['nl' => 'Nederlands', 'en' => 'English', 'ar' => 'العربية'];
    $label = 'margin:0 0 6px; font-size:12px; font-weight:bold; letter-spacing:' . ($isRtl ? '0' : '1px') . '; text-transform:uppercase; color:' . $gold . ';';
@endphp
<x-mail.layout
    :is-rtl="$isRtl"
    :title="__('email.contact.title')"
    :preheader="$contactMessage->subject ?: __('email.contact.no_subject')"
    :eyebrow="__('home.nav_contact')"
    :heading="__('email.contact.title')"
    :internal="true">

    {{-- Sender --}}
    <tr>
        <td style="padding:28px 32px 0; text-align:{{ $start }};">
            <p style="{{ $label }}">{{ __('email.layout_b.sender') }}</p>
            <p style="margin:0; font-size:14px; line-height:1.7;">
                <strong style="font-size:16px; color:{{ $dark }};"><bdi>{{ $contactMessage->name }}</bdi></strong><br>
                <a href="mailto:{{ $contactMessage->email }}" style="color:{{ $accent }}; text-decoration:none; font-weight:bold;">{{ $contactMessage->email }}</a><br>
                <span style="color:{{ $muted }};">
                    {{ __('email.new_order.language') }}: {{ $languages[$contactMessage->locale] ?? '—' }}
                    · {{ $contactMessage->created_at->copy()->locale(app()->getLocale())->isoFormat('D MMMM YYYY, HH:mm') }}
                </span>
            </p>
        </td>
    </tr>

    {{-- Subject + message --}}
    <tr>
        <td style="padding:24px 32px 0; text-align:{{ $start }};">
            <p style="{{ $label }}">{{ __('email.layout_b.message') }}</p>
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:{{ $panel }}; border:1px solid {{ $line }}; border-radius:14px;" dir="{{ $dir }}">
                <tr>
                    <td style="padding:18px 20px; text-align:{{ $start }};">
                        <p style="margin:0 0 10px; font-family:{{ $headingFont }}; font-size:17px; font-weight:bold; color:{{ $dark }};" dir="auto">{{ $contactMessage->subject ?: __('email.contact.no_subject') }}</p>
                        <div style="font-size:15px; line-height:1.7; color:{{ $dark }}; white-space:pre-line;" dir="auto">{{ $contactMessage->message }}</div>
                    </td>
                </tr>
            </table>
        </td>
    </tr>

    {{-- Button + reply hint --}}
    <tr>
        <td style="padding:28px 32px 0; text-align:{{ $start }};">
            <x-mail.button :href="$adminUrl" :dark="true">{{ __('email.contact.open_in_admin') }}</x-mail.button>
            <p style="margin:16px 0 0; font-size:13px; line-height:1.6; color:{{ $muted }};">
                <span style="color:{{ $gold }};">&#9670;</span>&nbsp; {{ __('email.contact.reply_hint') }}
            </p>
        </td>
    </tr>
</x-mail.layout>
