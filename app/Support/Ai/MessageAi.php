<?php

namespace App\Support\Ai;

use App\Models\ContactMessage;

/**
 * Sorts a new contact message: what it is about and how urgent it is,
 * so the team sees complaints and order problems first.
 */
class MessageAi
{
    public const CATEGORIES = ['order', 'delivery', 'return', 'product', 'payment', 'complaint', 'business', 'other', 'spam'];

    public const PRIORITIES = ['urgent', 'normal', 'low'];

    public function __construct(private Ai $ai)
    {
    }

    /** @return array{category: string, priority: string} */
    public function sort(ContactMessage $message): array
    {
        $text = implode("\n", [
            'Sort this message sent through the shop\'s contact form.',
            'category: order (status, change, cancel), delivery (late, lost, damaged parcel), return (return or exchange), product (sizes, material, availability), payment, complaint (unhappy customer), business (wholesale, collaboration, influencer), other, spam.',
            'priority: urgent (a problem with a paid or shipped order, a damaged or wrong item, an angry customer, anything with a deadline today or tomorrow), normal (a question that needs an answer), low (thanks, compliments, business offers, spam).',
            'Subject: ' . str_replace(['<', '>'], '', (string) $message->subject),
            "<message>\n" . str_replace(['<', '>'], '', $message->message) . "\n</message>",
        ]);

        $data = $this->ai->json('message', Ai::BRAND . "\n\nYou sort customer service messages.", [['type' => 'text', 'text' => $text]], [
            'type' => 'object',
            'properties' => [
                'category' => ['type' => 'string', 'enum' => self::CATEGORIES],
                'priority' => ['type' => 'string', 'enum' => self::PRIORITIES],
            ],
            'required' => ['category', 'priority'],
            'additionalProperties' => false,
        ]);

        if (! in_array($data['category'] ?? null, self::CATEGORIES, true) || ! in_array($data['priority'] ?? null, self::PRIORITIES, true)) {
            throw new AiException('unreadable');
        }

        return ['category' => $data['category'], 'priority' => $data['priority']];
    }

    public function apply(ContactMessage $message): void
    {
        $result = $this->sort($message);
        $message->forceFill(['ai_category' => $result['category'], 'ai_priority' => $result['priority']])->save();
    }
}
