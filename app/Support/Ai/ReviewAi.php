<?php

namespace App\Support\Ai;

use App\Models\Product;
use App\Models\Review;

/**
 * Reviews and AI: a check of each new review before the owner approves it,
 * and a short "what customers say" summary of a product's approved reviews.
 */
class ReviewAi
{
    public const FLAGS = ['ok', 'spam', 'abusive', 'personal_data', 'off_topic'];

    /** Summaries need at least this many approved reviews with text. */
    public const MIN_FOR_SUMMARY = 3;

    public function __construct(private Ai $ai)
    {
    }

    /** @return array{flag: string, reason: array<string, string>|null} */
    public function check(Review $review): array
    {
        $text = implode("\n", [
            'Check this product review before the shop owner publishes it. Choose one flag:',
            '- ok: an honest opinion about the product or the order, positive or negative (negative reviews are fine).',
            '- spam: advertising, links, gibberish or clearly not written by a customer.',
            '- abusive: insults, hate, threats or sexual content.',
            '- personal_data: contains a phone number, email, address or someone\'s full name other than the author.',
            '- off_topic: not about the product or the order at all.',
            'For any flag except ok, give a short reason (max 20 words) in Dutch, English and Arabic for the owner.',
            'Product: ' . $review->product?->baseText('name'),
            'Stars: ' . $review->rating . '/5',
            "<review>\n" . $review->comment . "\n</review>",
        ]);
        $schema = [
            'type' => 'object',
            'properties' => [
                'flag' => ['type' => 'string', 'enum' => self::FLAGS],
                'reason' => Ai::perLanguage(['type' => 'string']),
            ],
            'required' => ['flag', 'reason'],
            'additionalProperties' => false,
        ];

        $data = $this->ai->json('review_check', Ai::BRAND . "\n\nYou help moderate customer reviews.", [['type' => 'text', 'text' => $text]], $schema);
        $flag = in_array($data['flag'] ?? null, self::FLAGS, true) ? $data['flag'] : throw new AiException('unreadable');

        return [
            'flag' => $flag,
            'reason' => $flag === 'ok' ? null : self::texts($data['reason'] ?? [], 250),
        ];
    }

    /** Store the result of check() on the review. */
    public function applyCheck(Review $review): void
    {
        $result = $this->check($review);
        $review->forceFill(['ai_flag' => $result['flag'], 'ai_reason' => $result['reason']])->save();
    }

    /** @return array<string, string|int>|null  {nl, en, ar, count} or null when there are too few reviews */
    public function summarize(Product $product): ?array
    {
        $reviews = $product->reviews()->approved()->whereNotNull('comment')->where('comment', '!=', '')
            ->latest('approved_at')->take(60)->get(['rating', 'comment']);
        if ($reviews->count() < self::MIN_FOR_SUMMARY) {
            return null;
        }

        $lines = $reviews->map(fn ($r) => "<review stars=\"{$r->rating}\">" . str_replace(['<', '>'], '', $r->comment) . '</review>')->implode("\n");
        $text = implode("\n\n", [
            'Summarise what customers say about this product, in Dutch (nl), English (en) and Arabic (ar).',
            'Product: ' . $product->baseText('name'),
            'Two or three short sentences per language, about 40 words. Mention what most reviews agree on (fit, fabric, quality, scent, delivery…) and a point of criticism only if several reviews share it. Do not quote names or add anything that is not in the reviews. Write as the shop, e.g. "Customers praise…".',
            $lines,
        ]);

        $data = $this->ai->json('review_summary', Ai::BRAND . "\n\nYou summarise reviews for product pages.", [['type' => 'text', 'text' => $text]], Ai::perLanguage(['type' => 'string']));

        return self::texts($data, 600) + ['count' => $reviews->count()];
    }

    /** Store (or clear) the product's summary. */
    public function applySummary(Product $product): void
    {
        $product->forceFill(['review_summary' => $this->summarize($product)])->saveQuietly();
    }

    /** @return array<string, string> */
    private static function texts(array $data, int $max): array
    {
        $out = [];
        foreach (['nl', 'en', 'ar'] as $locale) {
            $out[$locale] = mb_substr(trim((string) ($data[$locale] ?? '')), 0, $max);
            if ($out[$locale] === '') {
                throw new AiException('unreadable');
            }
        }

        return $out;
    }
}
