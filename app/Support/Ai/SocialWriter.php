<?php

namespace App\Support\Ai;

use App\Models\Product;

/**
 * Social media post ideas for one product: an Instagram caption and a short
 * TikTok caption per language, hashtags, and an idea for a short video.
 * Shown to copy; nothing is posted or saved.
 */
class SocialWriter
{
    public function __construct(private Ai $ai)
    {
    }

    /** @return array{posts: array<string, array{caption: string, short: string}>, hashtags: list<string>, reel_idea: string} */
    public function write(Product $product): array
    {
        $adminLocale = app()->getLocale();
        $texts = collect(['nl', 'en', 'ar'])->mapWithKeys(fn ($l) => [$l => array_filter([
            'name' => $product->textIn('name', $l),
            'short_description' => $product->textIn('short_description', $l),
        ])])->all();

        $content = Images::blocks(Images::forProduct($product, 3));
        $content[] = ['type' => 'text', 'text' => implode("\n\n", [
            'Write social media posts for this product in Dutch (nl), English (en) and Arabic (ar).',
            'Price: €' . number_format((float) $product->currentPrice(), 2, '.', '') . '. Link: ' . route('products.show', ['locale' => 'nl', 'product' => $product]) . ' (the post says "link in bio", no URL).',
            "<texts>\n" . json_encode($texts, JSON_UNESCAPED_UNICODE) . "\n</texts>",
            'The video idea is for the shop owner, in ' . Ai::languageName($adminLocale) . '.',
        ])];

        $post = [
            'type' => 'object',
            'properties' => [
                'caption' => ['type' => 'string', 'description' => 'Instagram caption: 2 to 4 short lines and a soft call to action. At most 2 emoji.'],
                'short' => ['type' => 'string', 'description' => 'TikTok caption: one line, max 100 characters.'],
            ],
            'required' => ['caption', 'short'],
            'additionalProperties' => false,
        ];
        $schema = [
            'type' => 'object',
            'properties' => [
                'posts' => Ai::perLanguage($post),
                'hashtags' => ['type' => 'array', 'items' => ['type' => 'string'], 'description' => '8 to 12 hashtags mixing Dutch, English and Arabic, without spaces.'],
                'reel_idea' => ['type' => 'string', 'description' => 'A 15-second video idea: 3 or 4 shots with what to film.'],
            ],
            'required' => ['posts', 'hashtags', 'reel_idea'],
            'additionalProperties' => false,
        ];

        $data = $this->ai->json('social', str_replace('no emoji.', 'emoji only where the format asks.', Ai::BRAND) . "\n\nYou write social media posts for the shop's own accounts.", $content, $schema);

        $posts = [];
        foreach (['nl', 'en', 'ar'] as $locale) {
            $posts[$locale] = [
                'caption' => trim((string) ($data['posts'][$locale]['caption'] ?? '')),
                'short' => trim((string) ($data['posts'][$locale]['short'] ?? '')),
            ];
        }
        if (blank($posts['nl']['caption'])) {
            throw new AiException('unreadable');
        }

        return [
            'posts' => $posts,
            'hashtags' => collect($data['hashtags'] ?? [])->map(fn ($t) => '#' . ltrim(preg_replace('/\s+/u', '', (string) $t), '#'))->filter(fn ($t) => $t !== '#')->unique()->take(15)->values()->all(),
            'reel_idea' => trim((string) ($data['reel_idea'] ?? '')),
        ];
    }
}
