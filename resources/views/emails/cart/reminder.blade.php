@php
    // Email clients ignore most CSS: layout uses tables and inline styles only.
    extract(\App\Support\MailTheme::vars($isRtl));
@endphp
<x-mail.layout
    :is-rtl="$isRtl"
    :title="__('email.cart_reminder.subject')"
    :preheader="__('email.cart_reminder.preheader')"
    :eyebrow="__($second ? 'email.cart_reminder.subject_second' : 'email.cart_reminder.subject')"
    :heading="__('email.order.greeting', ['name' => $user->name])"
    :intro="__($second ? 'email.cart_reminder.intro_second' : 'email.cart_reminder.intro')">

    @if (! empty($personal))
        <tr>
            <td style="padding:12px 32px 0; text-align:{{ $start }}; font-size:15px; line-height:1.7; color:{{ $dark }};" dir="{{ $dir }}">{{ $personal }}</td>
        </tr>
    @endif

    {{-- Cart lines --}}
    <tr>
        <td style="padding:20px 32px 0;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" dir="{{ $dir }}">
                @foreach ($lines as $cartLine)
                    @php $product = $cartLine->product; $images = $product->imageUrls(); @endphp
                    <tr>
                        <td width="72" style="padding:14px 0; border-bottom:1px solid {{ $line }}; vertical-align:middle;">
                            @if ($images)
                                <img src="{{ $images[0] }}" width="56" height="70" alt="" style="display:block; width:56px; height:70px; object-fit:cover; border-radius:10px; background:{{ $panel }};">
                            @endif
                        </td>
                        <td style="padding:14px 0; border-bottom:1px solid {{ $line }}; text-align:{{ $start }}; font-size:14px; line-height:1.5; vertical-align:middle;">
                            <span dir="auto" style="font-weight:bold; color:{{ $dark }};">{{ $product->name }}</span>
                            @if ($cartLine->variant)
                                <br><span dir="auto" style="font-size:13px; color:{{ $muted }};">{{ $cartLine->variant->label() }}</span>
                            @endif
                            <br><span style="font-size:13px; color:{{ $muted }};">{{ (int) $cartLine->quantity }} × {{ money($cartLine->unitPrice()) }}</span>
                        </td>
                    </tr>
                @endforeach
            </table>
            <p style="margin:14px 0 0; font-size:13px; line-height:1.6; color:{{ $muted }}; text-align:{{ $start }};">{{ __('email.cart_reminder.note') }}</p>
        </td>
    </tr>

    {{-- Back to the cart --}}
    <tr>
        <td style="padding:28px 32px 0;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:{{ $panel }}; border:1px solid {{ $line }}; border-radius:14px;" dir="{{ $dir }}">
                <tr>
                    <td style="padding:24px 18px; text-align:center;">
                        <x-mail.button :href="$cartUrl">{{ __('email.cart_reminder.button') }}</x-mail.button>
                    </td>
                </tr>
            </table>
        </td>
    </tr>

    {{-- Closing notes + unsubscribe --}}
    <tr>
        <td style="padding:28px 32px 0; text-align:{{ $start }}; font-size:13px; line-height:1.6; color:{{ $muted }};">
            <p style="margin:0 0 8px;">{{ __('email.cart_reminder.why') }} <a href="{{ $unsubscribeUrl }}" style="color:{{ $muted }};">{{ __('email.cart_reminder.unsubscribe') }}</a></p>
            <p style="margin:0; font-family:{{ $headingFont }}; font-size:15px; color:{{ $dark }};">{{ __('email.order.thanks') }}</p>
        </td>
    </tr>
</x-mail.layout>
