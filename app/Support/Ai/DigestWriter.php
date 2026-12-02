<?php

namespace App\Support\Ai;

/**
 * Turns the weekly numbers (shop totals and product names only, no customer
 * data) into a short summary and a few practical suggestions for the owner.
 */
class DigestWriter
{
    private const LANGUAGE_NAMES = ['nl' => 'Dutch', 'en' => 'English', 'ar' => 'Arabic'];

    private const SCHEMA = [
        'type' => 'object',
        'properties' => [
            'headline' => ['type' => 'string', 'description' => 'One short sentence: the most important thing about the week.'],
            'summary' => ['type' => 'string', 'description' => '2 to 4 sentences on how the week went, with the key numbers.'],
            'suggestions' => [
                'type' => 'array',
                'description' => 'At most 3 concrete actions for the coming week, each one sentence, based on the numbers.',
                'items' => ['type' => 'string'],
            ],
        ],
        'required' => ['headline', 'summary', 'suggestions'],
        'additionalProperties' => false,
    ];

    /** @return array{headline: string, summary: string, suggestions: list<string>} */
    public function write(array $facts, string $locale): array
    {
        $language = self::LANGUAGE_NAMES[$locale] ?? 'Dutch';
        $text = "Write the weekly summary in {$language}.\n\nLast week's numbers (amounts in euro, dates are the week from Monday to Sunday; change is percent versus the week before, null when there is nothing to compare):\n<numbers>\n"
            . json_encode($facts, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)
            . "\n</numbers>";

        $data = json_decode($this->ask($this->systemPrompt(), [['type' => 'text', 'text' => $text]], self::SCHEMA), true);
        if (! is_array($data) || blank($data['summary'] ?? null)) {
            throw new AiException('unreadable');
        }

        return [
            'headline' => trim((string) ($data['headline'] ?? '')),
            'summary' => trim((string) $data['summary']),
            'suggestions' => collect($data['suggestions'] ?? [])->map(fn ($s) => trim((string) $s))->filter()->take(3)->values()->all(),
        ];
    }

    private function systemPrompt(): string
    {
        return <<<'PROMPT'
        You write the Monday summary for the owner of Rukn, a small online shop in the Netherlands that sells modest abayas and electric mabkharas. The owner reads it on the phone in a minute.

        Rules:
        - Use only the numbers given. Do not invent causes, trends or figures; say "compared with the week before" only when a change is given.
        - A quiet week (few or no orders) is normal for a small shop: say so calmly, without alarm.
        - Suggestions are concrete and doable this week: restock a named product, approve waiting reviews, answer unread messages, look at open problem reports, promote a product that sold well. No generic marketing advice. Fewer is fine; give none if nothing needs doing.
        - Plain text, no markdown, no emoji. Amounts as written in the numbers, with the euro sign.
        PROMPT;
    }

    /**
     * One Claude call; separate so tests can replace it.
     *
     * @param  list<array<string, mixed>>  $content
     * @param  array<string, mixed>  $schema
     */
    protected function ask(string $system, array $content, array $schema): string
    {
        return Claude::json($system, $content, $schema);
    }
}
