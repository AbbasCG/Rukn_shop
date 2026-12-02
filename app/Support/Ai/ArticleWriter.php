<?php

namespace App\Support\Ai;

use Illuminate\Support\Str;

/**
 * Writes a blog article in nl/en/ar from a topic, for people searching
 * Google ("how to use an electric mabkhara", "abaya for work"), and picks
 * up to four catalogue products that fit it.
 */
class ArticleWriter
{
    public function __construct(private Ai $ai, private ShopAssistant $assistant)
    {
    }

    /** @return array{slug: string, title: array, excerpt: array, body: array, product_ids: list<int>} */
    public function write(string $topic, ?string $keywords = null): array
    {
        $text = implode("\n\n", array_filter([
            "Write a blog article for the Rukn website about:\n<notes>" . str_replace(['<', '>'], '', $topic) . '</notes>',
            $keywords ? "Search terms to use naturally (not stuffed):\n<notes>" . str_replace(['<', '>'], '', $keywords) . '</notes>' : null,
            'Write it in Dutch (nl), English (en) and Arabic (ar): the same article, written naturally for each language, not translated word for word.',
            'Per language: a title (max 65 characters, with the main search term), an excerpt (1–2 sentences, max 160 characters, used as the Google description) and a body of 500–800 words.',
            'Body format: plain text. Paragraphs separated by a blank line. Section headings on their own line starting with "## ". Lists as lines starting with "- ". No links, no bold, no other markdown. Practical and helpful first; mention the shop\'s products only where they truly fit, by name.',
            'Only general knowledge that is safe and correct (e.g. how bakhoor is used, how to care for linen). No medical or religious rulings, no claims about the shop that are not in the catalogue.',
            "Choose up to 4 products from the catalogue that fit the article (by id), or none.\n<catalogue>\n" . $this->assistant->catalogue('en') . "\n</catalogue>",
            'Also give a short URL slug in English (lowercase words joined by hyphens, max 6 words).',
        ]));

        $block = [
            'type' => 'object',
            'properties' => [
                'title' => ['type' => 'string'],
                'excerpt' => ['type' => 'string'],
                'body' => ['type' => 'string'],
            ],
            'required' => ['title', 'excerpt', 'body'],
            'additionalProperties' => false,
        ];

        $data = $this->ai->json('article', Ai::BRAND . "\n\nYou write the shop's blog articles.", [['type' => 'text', 'text' => $text]], [
            'type' => 'object',
            'properties' => [
                'slug' => ['type' => 'string'],
                'articles' => Ai::perLanguage($block),
                'product_ids' => ['type' => 'array', 'items' => ['type' => 'integer']],
            ],
            'required' => ['slug', 'articles', 'product_ids'],
            'additionalProperties' => false,
        ]);

        $result = ['slug' => Str::slug(Str::limit((string) ($data['slug'] ?? ''), 80, '')), 'title' => [], 'excerpt' => [], 'body' => []];
        foreach (['nl', 'en', 'ar'] as $locale) {
            $article = $data['articles'][$locale] ?? [];
            $result['title'][$locale] = mb_substr(trim((string) ($article['title'] ?? '')), 0, 150);
            $result['excerpt'][$locale] = mb_substr(trim((string) ($article['excerpt'] ?? '')), 0, 300);
            $result['body'][$locale] = mb_substr(trim((string) ($article['body'] ?? '')), 0, 20000);
            if ($result['title'][$locale] === '' || $result['body'][$locale] === '') {
                throw new AiException('unreadable');
            }
        }
        $result['product_ids'] = array_slice(array_values(array_unique(array_map('intval', (array) ($data['product_ids'] ?? [])))), 0, 4);

        return $result;
    }
}
