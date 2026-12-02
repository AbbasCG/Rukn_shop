@php
    // Monday summary for the staff. Email clients ignore most CSS: tables and inline styles only.
    extract(\App\Support\MailTheme::vars($isRtl));
    $label = 'margin:0 0 6px; font-size:12px; font-weight:bold; letter-spacing:' . ($isRtl ? '0' : '1px') . '; text-transform:uppercase; color:' . $gold . ';';
    $change = function (?float $percent) {
        if ($percent === null) {
            return '';
        }
        $color = $percent >= 0 ? '#047857' : '#B91C1C';
        $sign = $percent > 0 ? '+' : '';

        return '<span style="font-size:12px; font-weight:bold; color:' . $color . ';" dir="ltr">' . $sign . rtrim(rtrim(number_format($percent, 1), '0'), '.') . '%</span>';
    };
    $visitorChange = $f['visitors']['previous_visitors'] > 0
        ? round(($f['visitors']['visitors'] - $f['visitors']['previous_visitors']) / $f['visitors']['previous_visitors'] * 100, 1)
        : null;
    $kpis = [
        [__('email.digest.revenue'), money($f['sales']['revenue']), $change($f['sales']['change']['revenue'] ?? null)],
        [__('email.digest.orders'), (string) $f['sales']['orders'], $change($f['sales']['change']['orders'] ?? null)],
        [__('email.digest.average'), money($f['sales']['average']), $change($f['sales']['change']['average'] ?? null)],
        [__('email.digest.visitors'), (string) $f['visitors']['visitors'], $change($visitorChange)],
    ];
    $todo = array_values(array_filter([
        $f['reviews']['waiting_for_approval'] > 0 ? [trans_choice('email.digest.todo_reviews', $f['reviews']['waiting_for_approval'], ['count' => $f['reviews']['waiting_for_approval']]), $links['reviews']] : null,
        $f['messages']['unread'] > 0 ? [trans_choice('email.digest.todo_messages', $f['messages']['unread'], ['count' => $f['messages']['unread']]), $links['messages']] : null,
        $f['open_problem_reports'] > 0 ? [trans_choice('email.digest.todo_issues', $f['open_problem_reports'], ['count' => $f['open_problem_reports']]), $links['issues']] : null,
    ]));
@endphp
<x-mail.layout
    :is-rtl="$isRtl"
    :internal="true"
    :title="__('email.digest.title')"
    :preheader="$ai['headline'] ?? __('email.digest.intro', ['week' => $week])"
    :eyebrow="__('email.digest.eyebrow')"
    :heading="$week"
    :intro="__('email.digest.intro', ['week' => $week])">

    {{-- AI summary --}}
    @if ($ai)
        <tr>
            <td style="padding:28px 32px 0;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:{{ $dark }}; border-radius:16px;" dir="{{ $dir }}">
                    <tr>
                        <td style="padding:20px 22px; text-align:{{ $start }}; color:#FFFFFF;">
                            <p style="margin:0 0 8px; font-size:12px; font-weight:bold; color:{{ $goldLight }};">✦ {{ __('email.digest.ai_title') }}</p>
                            <p style="margin:0 0 10px; font-size:17px; font-weight:bold; line-height:1.45;">{{ $ai['headline'] }}</p>
                            <p style="margin:0; font-size:14px; line-height:1.7; color:#E9E4DA;">{{ $ai['summary'] }}</p>
                            @if (! empty($ai['suggestions']))
                                <p style="margin:16px 0 6px; font-size:12px; font-weight:bold; color:{{ $goldLight }};">{{ __('email.digest.suggestions') }}</p>
                                @foreach ($ai['suggestions'] as $suggestion)
                                    <p style="margin:0 0 6px; font-size:14px; line-height:1.6; color:#FFFFFF;">→ {{ $suggestion }}</p>
                                @endforeach
                            @endif
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    @endif

    {{-- Key numbers --}}
    <tr>
        <td style="padding:24px 32px 0;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" dir="{{ $dir }}">
                <tr>
                    @foreach ($kpis as $i => [$name, $value, $delta])
                        <td width="25%" valign="top" style="padding:{{ $i ? '0 0 0 8px' : '0' }};">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:{{ $panel }}; border:1px solid {{ $line }}; border-radius:14px;">
                                <tr>
                                    <td style="padding:14px 12px; text-align:{{ $start }};">
                                        <p style="margin:0; font-size:12px; color:{{ $muted }};">{{ $name }}</p>
                                        <p style="margin:6px 0 2px; font-size:18px; font-weight:bold; color:{{ $dark }};"><bdi>{{ $value }}</bdi></p>
                                        {!! $delta !!}
                                    </td>
                                </tr>
                            </table>
                        </td>
                    @endforeach
                </tr>
            </table>
            <p style="margin:8px 0 0; font-size:12px; color:{{ $muted }}; text-align:{{ $start }};">{{ __('email.digest.compared') }}</p>
        </td>
    </tr>

    {{-- Best sellers --}}
    <tr>
        <td style="padding:24px 32px 0; text-align:{{ $start }};">
            <p style="{{ $label }}">{{ __('email.digest.top_products') }}</p>
            @forelse ($f['top_products'] as $product)
                <p style="margin:0 0 6px; font-size:14px; line-height:1.6; color:{{ $dark }};">
                    <bdi>{{ $product['name'] }}</bdi> · {{ trans_choice('email.digest.units', $product['units'], ['count' => $product['units']]) }} · <bdi>{{ money($product['revenue']) }}</bdi>
                </p>
            @empty
                <p style="margin:0; font-size:14px; color:{{ $muted }};">{{ __('email.digest.no_sales') }}</p>
            @endforelse
        </td>
    </tr>

    {{-- Stock --}}
    @if (! empty($f['stock']['low']) || ! empty($f['stock']['sold_out']) || ! empty($f['stock']['forecast']))
        <tr>
            <td style="padding:24px 32px 0;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#FEF3C7; border:1px solid #F5DC8F; border-radius:14px;" dir="{{ $dir }}">
                    <tr>
                        <td style="padding:16px 18px; text-align:{{ $start }}; font-size:14px; line-height:1.6; color:#78350F;">
                            <strong>{{ __('email.digest.stock_title') }}</strong><br>
                            @foreach ($f['stock']['sold_out'] as $name)
                                <bdi>{{ __('email.new_order.out_of_stock_line', ['product' => $name]) }}</bdi><br>
                            @endforeach
                            @foreach ($f['stock']['low'] as $product)
                                <bdi>{{ __('email.new_order.low_stock_line', ['product' => $product['name'], 'count' => $product['stock']]) }}</bdi><br>
                            @endforeach
                            @if (! empty($f['stock']['forecast']))
                                <strong style="display:inline-block; margin-top:8px;">{{ __('email.digest.forecast_title') }}</strong><br>
                                @foreach ($f['stock']['forecast'] as $product)
                                    <bdi>{{ __('email.digest.forecast_line', ['product' => $product['name'], 'days' => $product['days_left'], 'count' => $product['stock']]) }}</bdi><br>
                                @endforeach
                            @endif
                            <a href="{{ $links['products'] }}" style="color:#78350F; font-weight:bold;">{{ __('email.digest.open_stock') }}</a>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    @endif

    {{-- Waiting for you --}}
    @if ($todo)
        <tr>
            <td style="padding:24px 32px 0; text-align:{{ $start }};">
                <p style="{{ $label }}">{{ __('email.digest.todo_title') }}</p>
                @foreach ($todo as [$text, $href])
                    <p style="margin:0 0 6px; font-size:14px; line-height:1.6;"><a href="{{ $href }}" style="color:{{ $dark }};">{{ $text }}</a></p>
                @endforeach
            </td>
        </tr>
    @endif

    <tr>
        <td style="padding:28px 32px 0; text-align:{{ $start }};">
            <x-mail.button :href="$links['reports']" :dark="true">{{ __('email.digest.open_reports') }}</x-mail.button>
        </td>
    </tr>
</x-mail.layout>
