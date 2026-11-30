@php
    // Email clients ignore most CSS: layout uses tables and inline styles only.
    extract(\App\Support\MailTheme::vars($isRtl));
    $paymentLabel = __('checkout.form.payment_options.' . $order->payment_method);
    if ($paymentLabel === 'checkout.form.payment_options.' . $order->payment_method) {
        $paymentLabel = $order->payment_method;
    }
@endphp
<x-mail.layout
    :is-rtl="$isRtl"
    :title="__('email.order.subject', ['number' => $order->number])"
    :preheader="__('email.order.preheader')"
    :eyebrow="__('email.order.order_number') . ' #' . $order->number"
    :heading="__('email.order.greeting', ['name' => $order->name])"
    :intro="__('email.order.intro')">

    {{-- Order number + date --}}
    <tr>
        <td style="padding:28px 32px 20px;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:{{ $panel }}; border:1px solid {{ $line }}; border-radius:14px;" dir="{{ $dir }}">
                <tr>
                    <td style="padding:16px 18px; text-align:{{ $start }}; font-size:12px; color:{{ $muted }};">
                        {{ __('email.order.order_number') }}<br>
                        <strong style="font-size:16px; color:{{ $dark }};">#{{ $order->number }}</strong>
                    </td>
                    <td style="padding:16px 18px; text-align:{{ $end }}; font-size:12px; color:{{ $muted }};">
                        {{ __('email.order.order_date') }}<br>
                        <strong style="font-size:16px; color:{{ $dark }};">{{ $order->created_at->copy()->locale(app()->getLocale())->isoFormat('D MMMM YYYY') }}</strong>
                    </td>
                </tr>
            </table>
        </td>
    </tr>

    @include('emails.orders.partials.summary')

    {{-- Payment + address --}}
    <tr>
        <td style="padding:24px 32px 0;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" dir="{{ $dir }}">
                <tr>
                    <td width="50%" style="padding-{{ $end }}:12px; vertical-align:top; text-align:{{ $start }}; font-size:14px; line-height:1.6;">
                        <p style="margin:0 0 4px; font-size:12px; font-weight:bold; letter-spacing:{{ $isRtl ? '0' : '1px' }}; text-transform:uppercase; color:{{ $gold }};">{{ __('email.order.payment') }}</p>
                        <p style="margin:0; color:{{ $muted }};">
                            {{ $paymentLabel }}
                            @if ($order->payment_method === 'cod')
                                <br>{{ __('email.order.payment_cod_note', ['total' => money($order->total)]) }}
                            @elseif ($order->payment_status === 'paid')
                                <br>{{ __('checkout.payment.paid_online') }}
                            @endif
                        </p>
                    </td>
                    <td width="50%" style="vertical-align:top; text-align:{{ $start }}; font-size:14px; line-height:1.6;">
                        <p style="margin:0 0 4px; font-size:12px; font-weight:bold; letter-spacing:{{ $isRtl ? '0' : '1px' }}; text-transform:uppercase; color:{{ $gold }};">{{ __('email.order.shipping_address') }}</p>
                        <p style="margin:0; color:{{ $muted }};" dir="auto">
                            {{ $order->name }}<br>
                            {{ $order->address_line1 }}<br>
                            @if ($order->address_line2){{ $order->address_line2 }}<br>@endif
                            {{ $order->postal_code }} {{ $order->city }}<br>
                            {{ $order->country }}
                        </p>
                    </td>
                </tr>
            </table>
        </td>
    </tr>

    {{-- Delivery + button --}}
    <tr>
        <td style="padding:28px 32px 0; text-align:{{ $start }};">
            <p style="margin:0 0 20px; font-size:14px; line-height:1.6; color:{{ $muted }};">{{ policy_text('email.order.delivery') }}</p>
            <x-mail.button :href="$orderUrl">{{ __('email.order.view_order') }}</x-mail.button>
        </td>
    </tr>

    {{-- Closing notes --}}
    <tr>
        <td style="padding:28px 32px 0; text-align:{{ $start }}; font-size:13px; line-height:1.6; color:{{ $muted }};">
            <p style="margin:0 0 8px;">{{ policy_text('email.order.returns') }}</p>
            @if ($order->hasInvoice())
                <p style="margin:0 0 8px;">{{ __('email.order.invoice_attached', ['number' => $order->invoice_number]) }}</p>
            @endif
            <p style="margin:0 0 8px;">{{ __('email.order.questions', ['email' => config('shop.contact_email')]) }}</p>
            <p style="margin:0; font-family:{{ $headingFont }}; font-size:15px; color:{{ $dark }};">{{ __('email.order.thanks') }}</p>
        </td>
    </tr>
</x-mail.layout>
