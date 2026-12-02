<?php

namespace App\Support\Ai;

use App\Models\Order;

/**
 * Drafts a WhatsApp reply to a message the team pastes in, in the customer's
 * own language, with the facts of one order when its number is given.
 * The team copies the draft and sends it themselves.
 */
class WhatsAppDrafter
{
    public function __construct(private Ai $ai)
    {
    }

    /** @return array{reply: string, language: string, to_check: string, order: ?string} */
    public function draft(string $message, ?string $orderNumber = null): array
    {
        $order = $this->order($orderNumber);

        $text = implode("\n\n", array_filter([
            "<shop>\n" . ShopFacts::text('en') . "\n</shop>",
            $orderNumber !== null && $orderNumber !== ''
                ? "<orders>\n" . ($order ? $this->orderFacts($order) : 'No order found with number ' . $orderNumber . '.') . "\n</orders>"
                : 'No order number was given; do not guess order details.',
            "The customer's WhatsApp message:\n<message>\n" . str_replace(['<', '>'], '', $message) . "\n</message>",
        ]));

        $system = Ai::BRAND . "\n\n" . <<<'PROMPT'
        You draft WhatsApp replies for Rukn's customer service. A team member checks your draft, edits it and sends it.

        Rules:
        - Reply in the language the customer wrote in (Dutch, English, Arabic or another), in the feminine when writing Arabic.
        - WhatsApp style: short and warm, 1 to 4 short paragraphs, no sign-off name needed, at most one fitting emoji or none.
        - Use only the facts in <shop> and <orders>. Never promise refunds, discounts, delivery dates, stock or exceptions they do not support. When a fact is missing, say the team will check and come back, and write in to_check what must be checked.
        - Do not repeat full addresses or payment details.
        - Plain text, no markdown.
        PROMPT;

        $data = $this->ai->json('whatsapp', $system, [['type' => 'text', 'text' => $text]], [
            'type' => 'object',
            'properties' => [
                'reply' => ['type' => 'string'],
                'language' => ['type' => 'string', 'description' => 'Two-letter code of the language of the reply.'],
                'to_check' => ['type' => 'string', 'description' => 'What the team must check before sending, in English; empty when nothing.'],
            ],
            'required' => ['reply', 'language', 'to_check'],
            'additionalProperties' => false,
        ]);

        $reply = trim((string) ($data['reply'] ?? ''));
        if ($reply === '') {
            throw new AiException('unreadable');
        }

        return [
            'reply' => mb_substr($reply, 0, 3000),
            'language' => mb_substr((string) ($data['language'] ?? ''), 0, 5),
            'to_check' => mb_substr(trim((string) ($data['to_check'] ?? '')), 0, 500),
            'order' => $order ? str_pad((string) $order->id, 6, '0', STR_PAD_LEFT) : null,
        ];
    }

    private function order(?string $number): ?Order
    {
        $digits = preg_replace('/\D/', '', (string) $number);

        return $digits === '' ? null : Order::with('items')->find((int) $digits);
    }

    private function orderFacts(Order $o): string
    {
        return implode('; ', array_filter([
            'Order #' . str_pad((string) $o->id, 6, '0', STR_PAD_LEFT),
            'customer first name ' . (preg_split('/\s+/u', trim((string) $o->name))[0] ?? ''),
            'placed ' . $o->created_at->toDateString(),
            'status ' . $o->status,
            'payment ' . $o->payment_method . ' / ' . $o->payment_status,
            'total €' . number_format((float) $o->total, 2, '.', ''),
            'items: ' . $o->items->map(fn ($i) => $i->product_name . ($i->variant_label ? " ({$i->variant_label})" : '') . ' x' . $i->quantity)->implode(', '),
            $o->tracking_number ? 'tracking ' . strtoupper((string) $o->tracking_carrier) . ' ' . $o->tracking_number : null,
            $o->shipped_at ? 'shipped ' . $o->shipped_at->toDateString() : null,
            $o->delivered_at ? 'delivered ' . $o->delivered_at->toDateString() : null,
        ]));
    }
}
