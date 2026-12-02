<?php

namespace App\Support\Ai;

use Illuminate\Support\Facades\Cache;

/**
 * When the normal search finds nothing ("summer abaya for work", "gift for
 * my mother"), the AI picks the catalogue products that fit what was meant.
 * Each query is answered once a day (cached); visitors' calls count against
 * the chat limit.
 */
class SmartSearch
{
    public function __construct(private Ai $ai, private ShopAssistant $assistant)
    {
    }

    /** @return list<int> product ids, best first (empty when nothing fits or the AI is unavailable) */
    public function match(string $query, string $locale): array
    {
        $query = trim(preg_replace('/\s+/u', ' ', $query));
        if (! Ai::on('smart_search') || mb_strlen($query) < 3 || mb_strlen($query) > 100) {
            return [];
        }

        $key = 'ai-search:' . $locale . ':' . md5(mb_strtolower($query));
        $cached = Cache::get($key);
        if (is_array($cached)) {
            return $cached;
        }
        if (! AiUsage::consumeChat()) {
            return [];
        }

        try {
            $data = $this->ai->json(
                'smart_search',
                Ai::BRAND . "\n\nYou match shop searches to products.",
                [['type' => 'text', 'text' => "A visitor searched the shop for:\n<question>" . str_replace(['<', '>'], '', $query) . "</question>\n\nThe normal search found nothing. From the catalogue below, choose up to 8 products that fit what she meant (style, use, occasion, colour, price), best first. Choose none if nothing really fits.\n\n<catalogue>\n" . $this->assistant->catalogue($locale) . "\n</catalogue>"]],
                [
                    'type' => 'object',
                    'properties' => ['product_ids' => ['type' => 'array', 'items' => ['type' => 'integer']]],
                    'required' => ['product_ids'],
                    'additionalProperties' => false,
                ],
            );
        } catch (AiException) {
            return [];
        }

        $ids = array_slice(array_values(array_unique(array_map('intval', (array) ($data['product_ids'] ?? [])))), 0, 8);
        Cache::put($key, $ids, now()->addDay());

        return $ids;
    }
}
