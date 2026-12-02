<?php

namespace App\Support\Ai;

use Illuminate\Support\Collection;

/**
 * One personal sentence for the cart reminder email about what was left
 * in the cart ("The linen abaya you chose is light enough for warm days").
 * Only product facts are sent to the AI, never the customer's details.
 * Returns null when switched off, over the daily limit or on any failure:
 * the email then goes out as usual.
 */
class CartLineWriter
{
    public function __construct(private Ai $ai)
    {
    }

    /** @param Collection<int, \App\Models\Cart> $lines */
    public function line(Collection $lines, string $locale): ?string
    {
        if ($lines->isEmpty() || ! Ai::on('cart_lines') || ! AiUsage::consume()) {
            return null;
        }

        $products = $lines->take(4)->map(fn ($line) => array_filter([
            'name' => $line->product->textIn('name', $locale) ?? $line->product->baseText('name'),
            'choice' => $line->variant?->label($locale),
            'about' => mb_substr(strip_tags((string) ($line->product->textIn('short_description', $locale) ?? $line->product->baseText('short_description'))), 0, 200),
            'only_left' => $line->availableStock() <= 3 ? $line->availableStock() : null,
        ]))->values()->all();

        $text = implode("\n\n", [
            'Write one warm sentence (max 30 words) for a reminder email to a customer who left these products in her cart:',
            json_encode($products, JSON_UNESCAPED_UNICODE),
            'Say something specific and true about the product(s), based only on "about". Mention low stock only if "only_left" is given, calmly. No greeting, no pressure, no discounts, no exclamation marks, no emoji.',
            'Write it in ' . Ai::languageName($locale) . '.',
        ]);

        try {
            $data = $this->ai->json('cart_line', Ai::BRAND, [['type' => 'text', 'text' => $text]], [
                'type' => 'object',
                'properties' => ['sentence' => ['type' => 'string']],
                'required' => ['sentence'],
                'additionalProperties' => false,
            ]);
        } catch (AiException) {
            return null;
        }

        $sentence = trim((string) ($data['sentence'] ?? ''));

        return $sentence === '' ? null : mb_substr($sentence, 0, 300);
    }
}
