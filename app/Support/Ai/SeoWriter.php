<?php

namespace App\Support\Ai;

use App\Models\Product;

/**
 * Search-engine texts for a product in nl/en/ar (title, meta description,
 * shopping-feed title) and a short description (alt text) for each photo.
 */
class SeoWriter
{
    public const LOCALES = ['nl', 'en', 'ar'];

    public const MAX_IMAGES = 6;

    public function __construct(private Ai $ai)
    {
    }

    /**
     * @return array{seo: array<string, array{title: string, description: string, feed_title: string}>, alts: array<int, array<string, string>>}
     */
    public function write(Product $product): array
    {
        $images = $product->images()->orderByDesc('is_primary')->orderBy('id')->take(self::MAX_IMAGES)->get(['id', 'path']);
        $content = [];
        $photoIds = [];
        foreach ($images as $image) {
            $data = Images::fromPath($image->path);
            if ($data) {
                $photoIds[] = $image->id;
                $content[] = ['type' => 'text', 'text' => 'Photo ' . $image->id . ':'];
                $content = [...$content, ...Images::blocks([$data])];
            }
        }

        $texts = collect(self::LOCALES)->mapWithKeys(fn ($l) => [$l => array_filter([
            'name' => $product->textIn('name', $l),
            'short_description' => $product->textIn('short_description', $l),
            'long_description' => $product->textIn('long_description', $l),
        ])])->all();

        $content[] = ['type' => 'text', 'text' => implode("\n\n", [
            'Write search-engine texts for this product page in Dutch (nl), English (en) and Arabic (ar), and a short description of each photo above for visually impaired visitors and image search.',
            'Category: ' . ($product->category?->name ?? '-') . '. Price: €' . number_format((float) $product->currentPrice(), 2, '.', '') . '.',
            "Product texts per language (a missing language: write it from the others):\n<texts>\n" . json_encode($texts, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . "\n</texts>",
            $photoIds ? 'Describe photos with these ids: ' . implode(', ', $photoIds) . '.' : 'There are no photos: return an empty photos list.',
        ])];

        $langSchema = [
            'type' => 'object',
            'properties' => [
                'title' => ['type' => 'string', 'description' => 'Page title for search results, max 60 characters, without the shop name.'],
                'description' => ['type' => 'string', 'description' => 'Meta description, 120 to 155 characters, inviting but factual.'],
                'feed_title' => ['type' => 'string', 'description' => 'Google Shopping title, max 150 characters: product type, key features, colour.'],
            ],
            'required' => ['title', 'description', 'feed_title'],
            'additionalProperties' => false,
        ];
        $schema = [
            'type' => 'object',
            'properties' => [
                'seo' => Ai::perLanguage($langSchema, self::LOCALES),
                'photos' => [
                    'type' => 'array',
                    'items' => [
                        'type' => 'object',
                        'properties' => [
                            'id' => ['type' => 'integer'],
                            'nl' => ['type' => 'string'], 'en' => ['type' => 'string'], 'ar' => ['type' => 'string'],
                        ],
                        'required' => ['id', 'nl', 'en', 'ar'],
                        'additionalProperties' => false,
                    ],
                ],
            ],
            'required' => ['seo', 'photos'],
            'additionalProperties' => false,
        ];

        $data = $this->ai->json('seo', Ai::BRAND . "\n\nYou write SEO texts and image descriptions. Image descriptions: one sentence, max 125 characters, saying what is visible (product, colour, setting); no \"image of\".", $content, $schema);

        $seo = [];
        foreach (self::LOCALES as $locale) {
            $block = $data['seo'][$locale] ?? [];
            $seo[$locale] = [
                'title' => mb_substr(trim((string) ($block['title'] ?? '')), 0, 70),
                'description' => mb_substr(trim((string) ($block['description'] ?? '')), 0, 170),
                'feed_title' => mb_substr(trim((string) ($block['feed_title'] ?? '')), 0, 150),
            ];
        }
        if (blank($seo['nl']['title'])) {
            throw new AiException('unreadable');
        }

        $alts = [];
        foreach ($data['photos'] ?? [] as $photo) {
            $id = (int) ($photo['id'] ?? 0);
            if (in_array($id, $photoIds, true)) {
                $alts[$id] = array_map(fn ($l) => mb_substr(trim((string) ($photo[$l] ?? '')), 0, 160), array_combine(self::LOCALES, self::LOCALES));
            }
        }

        return ['seo' => $seo, 'alts' => $alts];
    }

    /** Write and save: SEO texts on the product, alt texts on its photos. Returns how many photos got a text. */
    public function apply(Product $product): int
    {
        $result = $this->write($product);
        $product->forceFill(['seo' => $result['seo']])->save();
        foreach ($result['alts'] as $id => $alt) {
            $product->images()->whereKey($id)->update(['alt' => json_encode($alt, JSON_UNESCAPED_UNICODE)]);
        }

        return count($result['alts']);
    }
}
