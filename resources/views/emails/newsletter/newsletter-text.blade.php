{{-- Plain-text part: raw output on purpose (no HTML entities in a text email). --}}
{!! $subject !!}

@foreach ($paragraphs as $paragraph)
{!! $paragraph !!}

@endforeach
@foreach ($products as $product)
- {!! $product->name !!}: {!! route('products.show', ['locale' => $locale, 'product' => $product]) !!}
@endforeach

{!! __('newsletter.email.shop_button') !!}: {!! $shopUrl !!}

{!! __('newsletter.email.why') !!} {!! __('newsletter.email.unsubscribe') !!}: {!! $unsubscribeUrl !!}
