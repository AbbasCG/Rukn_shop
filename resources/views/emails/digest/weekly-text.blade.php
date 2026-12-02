{{-- Plain-text part: raw output on purpose (no HTML entities in a text email). --}}
{!! __('email.digest.intro', ['week' => $week]) !!}

@if ($ai)
{!! $ai['headline'] !!}

{!! $ai['summary'] !!}
@foreach ($ai['suggestions'] as $suggestion)
- {!! $suggestion !!}
@endforeach

@endif
{!! __('email.digest.revenue') !!}: {!! money($f['sales']['revenue']) !!}
{!! __('email.digest.orders') !!}: {!! $f['sales']['orders'] !!}
{!! __('email.digest.average') !!}: {!! money($f['sales']['average']) !!}
{!! __('email.digest.visitors') !!}: {!! $f['visitors']['visitors'] !!}

{!! __('email.digest.top_products') !!}:
@forelse ($f['top_products'] as $product)
- {!! $product['name'] !!} · {!! trans_choice('email.digest.units', $product['units'], ['count' => $product['units']]) !!} · {!! money($product['revenue']) !!}
@empty
{!! __('email.digest.no_sales') !!}
@endforelse
@if (! empty($f['stock']['low']) || ! empty($f['stock']['sold_out']) || ! empty($f['stock']['forecast']))

{!! __('email.digest.stock_title') !!}
@foreach ($f['stock']['sold_out'] as $name)
- {!! __('email.new_order.out_of_stock_line', ['product' => $name]) !!}
@endforeach
@foreach ($f['stock']['low'] as $product)
- {!! __('email.new_order.low_stock_line', ['product' => $product['name'], 'count' => $product['stock']]) !!}
@endforeach
@if (! empty($f['stock']['forecast']))
{!! __('email.digest.forecast_title') !!}:
@foreach ($f['stock']['forecast'] as $product)
- {!! __('email.digest.forecast_line', ['product' => $product['name'], 'days' => $product['days_left'], 'count' => $product['stock']]) !!}
@endforeach
@endif
@endif

{!! __('email.digest.open_reports') !!}: {!! $links['reports'] !!}
