@php
    // Email clients ignore most CSS: layout uses tables and inline styles only.
    extract(\App\Support\MailTheme::vars($isRtl));
@endphp
<x-mail.layout
    :is-rtl="$isRtl"
    :title="__('email.review_request.subject', ['number' => $order->number])"
    :preheader="__('email.review_request.preheader')"
    :eyebrow="__('email.order.order_number') . ' #' . $order->number"
    :heading="__('email.order.greeting', ['name' => $order->name])"
    :intro="__('email.review_request.intro', ['number' => $order->number])">

    {{-- Products to review --}}
    <tr>
        <td style="padding:20px 32px 0;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" dir="{{ $dir }}">
                @foreach ($products as $product)
                    @php $images = $product->imageUrls(); @endphp
                    <tr>
                        @if ($images)
                            <td width="72" style="padding:14px 0; border-bottom:1px solid {{ $line }}; vertical-align:middle;">
                                <img src="{{ url($images[0]) }}" width="56" height="70" alt="" style="display:block; width:56px; height:70px; object-fit:cover; border-radius:10px; background:{{ $panel }};">
                            </td>
                        @endif
                        <td @unless ($images) colspan="2" @endunless style="padding:14px 0; border-bottom:1px solid {{ $line }}; text-align:{{ $start }}; vertical-align:middle;">
                            <p style="margin:0; font-size:15px; font-weight:bold; color:{{ $dark }};" dir="auto">{{ $product->name }}</p>
                            <p style="margin:6px 0 0; font-size:20px; line-height:1; letter-spacing:3px; color:{{ $gold }};" dir="ltr">☆☆☆☆☆</p>
                        </td>
                    </tr>
                @endforeach
            </table>
        </td>
    </tr>

    <tr>
        <td style="padding:28px 32px 0; text-align:{{ $start }};">
            <x-mail.button :href="$reviewUrl">{{ __('email.review_request.button') }}</x-mail.button>
            <p style="margin:16px 0 0; font-size:13px; line-height:1.6; color:{{ $muted }};">{{ __('email.review_request.note') }}</p>
        </td>
    </tr>

    {{-- Closing notes --}}
    <tr>
        <td style="padding:28px 32px 0; text-align:{{ $start }}; font-size:13px; line-height:1.6; color:{{ $muted }};">
            <p style="margin:0 0 8px;">{{ __('email.review_request.problem', ['email' => config('shop.contact_email')]) }}</p>
            <p style="margin:0; font-family:{{ $headingFont }}; font-size:15px; color:{{ $dark }};">{{ __('email.order.thanks') }}</p>
        </td>
    </tr>
</x-mail.layout>
