<?php

namespace App\Support\Ai;

use App\Models\Product;
use Illuminate\Support\Facades\Cache;

/**
 * The marketing calendar: the occasions of the coming months (Ramadan,
 * Eid, Mother's Day, Black Friday, holidays…) with when to start, a
 * campaign idea, a newsletter subject and products to feature. Kept until
 * the owner asks for a new plan.
 */
class SeasonPlanner
{
    public function __construct(private Ai $ai, private ShopAssistant $assistant)
    {
    }

    /** @return array{generated_at: string, items: list<array>}|null the last plan in this language */
    public function cached(?string $locale = null): ?array
    {
        return Cache::get('ai-seasons:' . ($locale ?? app()->getLocale()));
    }

    /** @return array{generated_at: string, items: list<array>} */
    public function plan(?string $locale = null): array
    {
        $locale ??= app()->getLocale();
        $today = now('Europe/Amsterdam')->toDateString();

        $text = implode("\n\n", [
            "Today is {$today}. Rukn sells to women in the Netherlands and Belgium, many of them Muslim, Arab, Turkish or Moroccan, and also Dutch customers who like modest fashion.",
            'List the occasions of the next 4 months that matter for this shop, in date order, at most 7: Islamic occasions (Ramadan, Eid al-Fitr, Eid al-Adha, Islamic New Year, Mawlid when relevant), Dutch ones (Mother\'s Day, Sinterklaas, Christmas gifts, summer holidays, back to school) and shopping days (Black Friday, Cyber Monday).',
            'Islamic dates move each year and depend on the moon: give your best estimate and set approximate to true for them. Do not list occasions that have already passed.',
            'Per occasion: the date, from when to start promoting (start_on), why it matters for this shop (one sentence), a concrete campaign idea (one or two sentences, no discounts unless as an option), a newsletter subject line, and up to 3 products from the catalogue to feature (by id).',
            'Write the texts in ' . Ai::languageName($locale) . ' (for the shop owner; in Arabic use neutral or masculine forms for the owner).',
            "<catalogue>\n" . $this->assistant->catalogue('en') . "\n</catalogue>",
        ]);

        $data = $this->ai->json('seasons', Ai::BRAND . "\n\nYou plan the shop's marketing calendar.", [['type' => 'text', 'text' => $text]], [
            'type' => 'object',
            'properties' => [
                'occasions' => [
                    'type' => 'array',
                    'items' => [
                        'type' => 'object',
                        'properties' => [
                            'name' => ['type' => 'string'],
                            'date' => ['type' => 'string', 'description' => 'YYYY-MM-DD'],
                            'approximate' => ['type' => 'boolean'],
                            'start_on' => ['type' => 'string', 'description' => 'YYYY-MM-DD'],
                            'why' => ['type' => 'string'],
                            'idea' => ['type' => 'string'],
                            'newsletter_subject' => ['type' => 'string'],
                            'product_ids' => ['type' => 'array', 'items' => ['type' => 'integer']],
                        ],
                        'required' => ['name', 'date', 'approximate', 'start_on', 'why', 'idea', 'newsletter_subject', 'product_ids'],
                        'additionalProperties' => false,
                    ],
                ],
            ],
            'required' => ['occasions'],
            'additionalProperties' => false,
        ]);

        $valid = fn ($date) => is_string($date) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) ? $date : null;
        $items = collect($data['occasions'] ?? [])
            ->filter(fn ($o) => is_array($o) && filled($o['name'] ?? null) && $valid($o['date'] ?? null) && $o['date'] >= $today)
            ->take(7)
            ->map(fn ($o) => [
                'name' => mb_substr((string) $o['name'], 0, 80),
                'date' => $o['date'],
                'approximate' => (bool) ($o['approximate'] ?? false),
                'start_on' => $valid($o['start_on'] ?? null),
                'why' => mb_substr((string) ($o['why'] ?? ''), 0, 300),
                'idea' => mb_substr((string) ($o['idea'] ?? ''), 0, 500),
                'newsletter_subject' => mb_substr((string) ($o['newsletter_subject'] ?? ''), 0, 150),
                'product_ids' => array_slice(array_values(array_map('intval', (array) ($o['product_ids'] ?? []))), 0, 3),
            ])
            ->sortBy('date')->values()->all();

        if (! $items) {
            throw new AiException('unreadable');
        }

        $plan = ['generated_at' => now()->toIso8601String(), 'items' => $items];
        Cache::forever('ai-seasons:' . $locale, $plan);

        return $plan;
    }

    /** Names and links of the suggested products that are still for sale. */
    public static function products(array $ids)
    {
        return Product::where('is_active', true)->whereIn('id', $ids)->get(['id', 'name', 'slug', 'translations']);
    }
}
