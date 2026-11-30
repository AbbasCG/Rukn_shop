@php
    // Email clients ignore most CSS: layout uses tables and inline styles only.
    extract(\App\Support\MailTheme::vars($isRtl));
@endphp
<x-mail.layout
    :is-rtl="$isRtl"
    :title="__('email.refund.subject', ['number' => $order->number])"
    :preheader="__('email.refund.preheader', ['amount' => money($return->total)])"
    :eyebrow="__('email.order.order_number') . ' #' . $order->number"
    :heading="__('email.order.greeting', ['name' => $order->name])"
    :intro="__('email.refund.intro', ['number' => $order->number, 'amount' => money($return->total), 'method' => $method])">

    {{-- Refunded items + total --}}
    <tr>
        <td style="padding:28px 32px 0;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:{{ $panel }}; border:1px solid {{ $line }}; border-radius:14px;" dir="{{ $dir }}">
                <tr>
                    <td style="padding:8px 18px 4px;">
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" dir="{{ $dir }}">
                            @foreach ($return->items as $returned)
                                <tr>
                                    <td style="padding:12px 0; border-bottom:1px solid {{ $line }}; text-align:{{ $start }}; font-size:14px;" dir="auto">{{ $returned->quantity }} × {{ $returned->orderItem->full_name }}</td>
                                    <td style="padding:12px 0; border-bottom:1px solid {{ $line }}; text-align:{{ $end }}; font-size:14px; white-space:nowrap; vertical-align:top;">{{ money($returned->price * $returned->quantity) }}</td>
                                </tr>
                            @endforeach
                            @if ((float) $return->shipping_amount > 0)
                                <tr>
                                    <td style="padding:12px 0; border-bottom:1px solid {{ $line }}; text-align:{{ $start }}; font-size:14px; color:{{ $muted }};">{{ __('email.refund.shipping') }}</td>
                                    <td style="padding:12px 0; border-bottom:1px solid {{ $line }}; text-align:{{ $end }}; font-size:14px; white-space:nowrap;">{{ money($return->shipping_amount) }}</td>
                                </tr>
                            @endif
                            <tr>
                                <td style="padding:14px 0 12px; text-align:{{ $start }}; font-size:17px; font-weight:bold;">{{ __('email.refund.total') }}</td>
                                <td style="padding:14px 0 12px; text-align:{{ $end }}; font-size:17px; font-weight:bold; color:{{ $accent }}; white-space:nowrap;">{{ money($return->total) }}</td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>
            <p style="margin:16px 0 0; font-size:13px; line-height:1.6; color:{{ $muted }}; text-align:{{ $start }};">{{ __('email.refund.timing') }}</p>
            <p style="margin:8px 0 0; font-size:13px; line-height:1.6; color:{{ $muted }}; text-align:{{ $start }};">{{ __('email.refund.attached', ['number' => $return->credit_note_number]) }}</p>
        </td>
    </tr>

    <tr>
        <td style="padding:28px 32px 0; text-align:{{ $start }};">
            <x-mail.button :href="$orderUrl">{{ __('email.refund.button') }}</x-mail.button>
        </td>
    </tr>

    {{-- Closing notes --}}
    <tr>
        <td style="padding:28px 32px 0; text-align:{{ $start }}; font-size:13px; line-height:1.6; color:{{ $muted }};">
            <p style="margin:0 0 8px;">{{ __('email.order.questions', ['email' => config('shop.contact_email')]) }}</p>
            <p style="margin:0; font-family:{{ $headingFont }}; font-size:15px; color:{{ $dark }};">{{ __('email.order.thanks') }}</p>
        </td>
    </tr>
</x-mail.layout>
