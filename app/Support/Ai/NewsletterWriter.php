<?php

namespace App\Support\Ai;

use App\Models\Coupon;
use App\Models\Product;

/**
 * Writes a newsletter (subject + body, plain text paragraphs) in nl/en/ar
 * from a short brief, the chosen products (or the newest ones) and the
 * discount codes that work today.
 */
class NewsletterWriter
{
    public function __construct(private Ai $ai)
    {
    }

    /**
     * @param  list<int>  $productIds
     * @return array<string, array{subject: string, body: string}>
     */
    public function write(string $brief, array $productIds = []): array
    {
        $products = Product::where('is_active', true)
            ->when($productIds, fn ($q) => $q->whereIn('id', $productIds), fn ($q) => $q->latest()->take(4))
            ->get();
        $productLines = $products->map(fn (Product $p) => [
            'name' => collect(['nl', 'en', 'ar'])->mapWithKeys(fn ($l) => [$l => $p->textIn('name', $l) ?? $p->baseText('name')])->all(),
            'price' => '€' . number_format((float) $p->currentPrice(), 2, '.', ''),
            'on_sale' => $p->saleIsRunning(),
            'about' => $p->textIn('short_description', 'en') ?? $p->baseText('short_description'),
        ])->all();
        $coupons = Coupon::all()->filter->isUsable()->map(fn (Coupon $c) => [
            'code' => $c->code,
            'what' => 'free shipping' . ($c->min_order_amount ? ' from €' . $c->min_order_amount : ''),
            'until' => $c->ends_on?->toDateString(),
        ])->values()->all();

        $text = implode("\n\n", [
            'Write a newsletter in Dutch (nl), English (en) and Arabic (ar). Same message in each language, written naturally for that language.',
            "The owner's brief:\n<notes>" . trim($brief) . '</notes>',
            "Products to feature (mention them by name, with price):\n" . json_encode($productLines, JSON_UNESCAPED_UNICODE),
            $coupons ? "Discount codes that work now (use one only if it fits the brief):\n" . json_encode($coupons) : 'There are no discount codes: do not invent one.',
            'Body: plain text, 3 to 5 short paragraphs separated by a blank line, a greeting at the start and "Team Rukn" (Arabic: "فريق ركن") at the end. No links, no markdown; the email adds the product cards and buttons itself.',
        ]);

        $block = [
            'type' => 'object',
            'properties' => [
                'subject' => ['type' => 'string', 'description' => 'Email subject, max 60 characters.'],
                'body' => ['type' => 'string'],
            ],
            'required' => ['subject', 'body'],
            'additionalProperties' => false,
        ];

        $data = $this->ai->json('newsletter', Ai::BRAND . "\n\nYou write the shop's newsletter.", [['type' => 'text', 'text' => $text]], Ai::perLanguage($block));

        $result = [];
        foreach (['nl', 'en', 'ar'] as $locale) {
            $result[$locale] = [
                'subject' => mb_substr(trim((string) ($data[$locale]['subject'] ?? '')), 0, 150),
                'body' => mb_substr(trim((string) ($data[$locale]['body'] ?? '')), 0, 10000),
            ];
            if ($result[$locale]['subject'] === '' || $result[$locale]['body'] === '') {
                throw new AiException('unreadable');
            }
        }

        return $result;
    }
}
