@php
    // Staff notification. Email clients ignore most CSS: layout uses tables and inline styles only.
    extract(\App\Support\MailTheme::vars($isRtl));
    $paymentLabel = __('checkout.form.payment_options.' . $order->payment_method);
    if ($paymentLabel === 'checkout.form.payment_options.' . $order->payment_method) {
        $paymentLabel = $order->payment_method;
    }
    $languages = ['nl' => 'Nederlands', 'en' => 'English', 'ar' => 'العربية'];
    $sectionLabel = 'margin:0 0 4px; font-size:12px; font-weight:bold; letter-spacing:' . ($isRtl ? '0' : '1px') . '; text-transform:uppercase; color:' . $gold . ';';
@endphp
<x-mail.layout
    :is-rtl="$isRtl"
    :internal="true"
    :title="__('email.new_order.subject', ['number' => $order->number, 'name' => $order->name, 'total' => money($order->total)])"
    :preheader="__('email.new_order.intro')"
    :eyebrow="__('email.order.order_number')"
    :heading="'#' . $order->number . ' · ' . money($order->total)"
    :intro="__('email.new_order.intro')">

    {{-- Low stock warning first: it needs action --}}
    @if ($lowStock->isNotEmpty())
        <tr>
            <td style="padding:28px 32px 0;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#FEF3C7; border:1px solid #F5DC8F; border-radius:14px;" dir="{{ $dir }}">
                    <tr>
                        <td style="padding:16px 18px; text-align:{{ $start }}; font-size:14px; line-height:1.6; color:#78350F;">
                            <strong>{{ __('email.new_order.low_stock_title') }}</strong><br>
                            @foreach ($lowStock as $product)
                                <bdi>{{ $product['stock'] > 0
                                    ? __('email.new_order.low_stock_line', ['product' => $product['name'], 'count' => $product['stock']])
                                    : __('email.new_order.out_of_stock_line', ['product' => $product['name']]) }}</bdi><br>
                            @endforeach
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    @endif

    {{-- Customer --}}
    <tr>
        <td style="padding:28px 32px 20px;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:{{ $panel }}; border:1px solid {{ $line }}; border-radius:14px;" dir="{{ $dir }}">
                <tr>
                    <td style="padding:16px 18px; text-align:{{ $start }}; font-size:14px; line-height:1.7; color:{{ $muted }};">
                        <p style="{{ $sectionLabel }}">{{ __('email.new_order.customer') }}</p>
                        <strong style="font-size:16px; color:{{ $dark }};"><bdi>{{ $order->name }}</bdi></strong><br>
                        {{ __('email.new_order.email') }}: <a href="mailto:{{ $order->email }}" style="color:{{ $dark }};">{{ $order->email }}</a><br>
                        {{ __('email.new_order.phone') }}: <a href="tel:{{ preg_replace('/[^0-9+]/', '', $order->phone) }}" style="color:{{ $dark }};" dir="ltr">{{ $order->phone }}</a><br>
                        {{ __('email.new_order.language') }}: {{ $languages[$order->locale] ?? $order->locale ?? '—' }}
                    </td>
                </tr>
            </table>
        </td>
    </tr>

    @include('emails.orders.partials.summary', ['itemsTitle' => __('email.new_order.items')])

    {{-- Payment + address --}}
    <tr>
        <td style="padding:24px 32px 0;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" dir="{{ $dir }}">
                <tr>
                    <td width="50%" style="padding-{{ $end }}:12px; vertical-align:top; text-align:{{ $start }}; font-size:14px; line-height:1.6;">
                        <p style="{{ $sectionLabel }}">{{ __('email.order.payment') }}</p>
                        <p style="margin:0; color:{{ $muted }};">
                            {{ $paymentLabel }}
                            @if ($order->payment_method === 'cod')
                                <br>{{ __('email.new_order.payment_cod_note', ['total' => money($order->total)]) }}
                            @elseif ($order->payment_status === 'paid')
                                <br>{{ __('checkout.payment.paid_online') }}
                            @endif
                        </p>
                    </td>
                    <td width="50%" style="vertical-align:top; text-align:{{ $start }}; font-size:14px; line-height:1.6;">
                        <p style="{{ $sectionLabel }}">{{ __('email.order.shipping_address') }}</p>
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

    {{-- Action --}}
    <tr>
        <td style="padding:28px 32px 0; text-align:{{ $start }};">
            <x-mail.button :href="$adminUrl" :dark="true">{{ __('email.new_order.open_in_admin') }}</x-mail.button>
            <p style="margin:16px 0 0; font-size:13px; line-height:1.6; color:{{ $muted }};">{{ __('email.new_order.reply_hint') }}</p>
        </td>
    </tr>
</x-mail.layout>
