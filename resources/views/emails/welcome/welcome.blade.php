@php
    // Email clients ignore most CSS: layout uses tables and inline styles only.
    extract(\App\Support\MailTheme::vars($isRtl));
    $perks = [
        ['title' => __('email.welcome.perk_orders_title'), 'text' => __('email.welcome.perk_orders'), 'url' => $ordersUrl],
        ['title' => __('email.welcome.perk_checkout_title'), 'text' => __('email.welcome.perk_checkout'), 'url' => $profileUrl],
        ['title' => __('email.welcome.perk_shipping_title'), 'text' => policy_text('email.welcome.perk_shipping'), 'url' => null],
    ];
@endphp
<x-mail.layout
    :is-rtl="$isRtl"
    :title="__('email.welcome.subject', ['name' => $user->name])"
    :preheader="__('email.welcome.preheader')"
    :eyebrow="__('email.layout_b.welcome_eyebrow')"
    :heading="__('email.welcome.greeting', ['name' => $user->name])"
    :intro="__('email.welcome.intro')">

    {{-- What the account gives you --}}
    <tr>
        <td style="padding:28px 32px 0;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:{{ $panel }}; border:1px solid {{ $line }}; border-radius:14px;" dir="{{ $dir }}">
                @foreach ($perks as $perk)
                    <tr>
                        <td width="14" style="padding:{{ $loop->first ? '20px' : '14px' }} 0 {{ $loop->last ? '20px' : '14px' }}; padding-{{ $start }}:20px; vertical-align:top; font-size:10px; line-height:22px; color:{{ $gold }};">&#9670;</td>
                        <td style="padding:{{ $loop->first ? '20px' : '14px' }} 20px {{ $loop->last ? '20px' : '14px' }} 12px; padding-{{ $start }}:12px; padding-{{ $end }}:20px; text-align:{{ $start }}; font-size:14px; line-height:1.6;{{ $loop->last ? '' : ' border-bottom:1px solid ' . $line . ';' }}">
                            <p style="margin:0 0 2px; font-weight:bold; color:{{ $dark }};">
                                @if ($perk['url'])
                                    <a href="{{ $perk['url'] }}" style="color:{{ $dark }}; text-decoration:underline;">{{ $perk['title'] }}</a>
                                @else
                                    {{ $perk['title'] }}
                                @endif
                            </p>
                            <p style="margin:0; color:{{ $muted }};">{{ $perk['text'] }}</p>
                        </td>
                    </tr>
                @endforeach
            </table>
        </td>
    </tr>

    {{-- Button --}}
    <tr>
        <td style="padding:28px 32px 0; text-align:{{ $start }};">
            <x-mail.button :href="$shopUrl">{{ __('email.welcome.action') }}</x-mail.button>
        </td>
    </tr>

    {{-- Closing notes --}}
    <tr>
        <td style="padding:28px 32px 0; text-align:{{ $start }}; font-size:13px; line-height:1.6; color:{{ $muted }};">
            <p style="margin:0 0 8px;">{{ __('email.welcome.questions', ['email' => config('shop.contact_email')]) }}</p>
            <p style="margin:0 0 8px;">{{ __('email.welcome.not_you') }}</p>
            <p style="margin:0; font-family:{{ $headingFont }}; font-size:15px; color:{{ $dark }};">{{ __('email.welcome.thanks') }}</p>
        </td>
    </tr>
</x-mail.layout>
