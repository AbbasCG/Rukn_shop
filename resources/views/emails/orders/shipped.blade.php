@php
    // Email clients ignore most CSS: layout uses tables and inline styles only.
    extract(\App\Support\MailTheme::vars($isRtl));
    $carrier = $order->carrierName();
    $sectionLabel = 'margin:0 0 4px; font-size:12px; font-weight:bold; letter-spacing:' . ($isRtl ? '0' : '1px') . '; text-transform:uppercase; color:' . $gold . ';';
@endphp
<x-mail.layout
    :is-rtl="$isRtl"
    :title="__($trackingUpdate ? 'email.shipped.subject_update' : 'email.shipped.subject', ['number' => $order->number])"
    :preheader="__('email.shipped.preheader')"
    :eyebrow="__('email.order.order_number') . ' #' . $order->number"
    :heading="__('email.order.greeting', ['name' => $order->name])"
    :intro="__($trackingUpdate ? 'email.shipped.intro_update' : 'email.shipped.intro', ['number' => $order->number])">

    {{-- Track & trace panel --}}
    <tr>
        <td style="padding:28px 32px 20px;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:{{ $panel }}; border:1px solid {{ $line }}; border-{{ $start }}:4px solid {{ $gold }}; border-radius:14px;" dir="{{ $dir }}">
                <tr>
                    <td style="padding:22px 22px 24px; text-align:{{ $start }}; font-size:14px; line-height:1.6;">
                        @if ($order->hasTracking())
                            <p style="{{ $sectionLabel }}">{{ $carrier ? __('email.shipped.carrier_number', ['carrier' => $carrier]) : __('email.shipped.tracking_number') }}</p>
                            <p style="margin:0 0 18px; font-family:'Courier New', Courier, monospace; font-size:20px; font-weight:bold; letter-spacing:1px; color:{{ $dark }};" dir="ltr">{{ $order->tracking_number }}</p>
                            @if ($trackingUrl)
                                <x-mail.button :href="$trackingUrl">{{ __('email.shipped.track') }}</x-mail.button>
                            @endif
                        @else
                            <p style="margin:0; color:{{ $muted }};">{{ __('email.shipped.no_tracking') }}</p>
                        @endif
                    </td>
                </tr>
            </table>
        </td>
    </tr>

    @include('emails.orders.partials.summary', ['itemsTitle' => __('email.shipped.items')])

    {{-- Address + delivery --}}
    <tr>
        <td style="padding:24px 32px 0; text-align:{{ $start }}; font-size:14px; line-height:1.6;">
            <p style="{{ $sectionLabel }}">{{ __('email.order.shipping_address') }}</p>
            <p style="margin:0 0 16px; color:{{ $muted }};" dir="auto">
                {{ $order->name }}<br>
                {{ $order->address_line1 }}<br>
                @if ($order->address_line2){{ $order->address_line2 }}<br>@endif
                {{ $order->postal_code }} {{ $order->city }}<br>
                {{ $order->country }}
            </p>
            <p style="margin:0 0 16px; color:{{ $muted }};">{{ policy_text('email.order.delivery') }}</p>
            @if ($order->payment_method === 'cod' && $order->payment_status !== 'paid')
                <p style="margin:0 0 16px; color:{{ $dark }}; font-weight:bold;">{{ __('email.order.payment_cod_note', ['total' => money($order->total)]) }}</p>
            @endif
            <a href="{{ $orderUrl }}" style="color:{{ $accent }}; font-weight:bold;">{{ __('email.order.view_order') }}</a>
        </td>
    </tr>

    {{-- Closing notes --}}
    <tr>
        <td style="padding:28px 32px 0; text-align:{{ $start }}; font-size:13px; line-height:1.6; color:{{ $muted }};">
            <p style="margin:0 0 8px;">{{ policy_text('email.order.returns') }}</p>
            @if ($order->hasInvoice() && ! $trackingUpdate)
                <p style="margin:0 0 8px;">{{ __('email.order.invoice_attached', ['number' => $order->invoice_number]) }}</p>
            @endif
            <p style="margin:0 0 8px;">{{ __('email.order.questions', ['email' => config('shop.contact_email')]) }}</p>
            <p style="margin:0; font-family:{{ $headingFont }}; font-size:15px; color:{{ $dark }};">{{ __('email.order.thanks') }}</p>
        </td>
    </tr>
</x-mail.layout>
