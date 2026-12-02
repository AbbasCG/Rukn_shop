<?php

namespace App\Support\Ai;

use App\Support\Payments;
use App\Support\Shipping;

/**
 * The shop's own policies for AI prompts, from the same texts the shipping
 * and FAQ pages show, so the AI never knows more (or less) than the site.
 */
class ShopFacts
{
    public static function text(string $locale = 'en'): string
    {
        $params = Shipping::textParams();
        $lines = [
            'Contact email: ' . config('shop.contact_email'),
            'Free shipping in the Netherlands from ' . $params['threshold'] . '; otherwise ' . $params['rate'] . '.',
            'Delivery in the Netherlands: ' . $params['min_days'] . '–' . $params['max_days'] . ' business days.',
            'Returns: within ' . $params['return_days'] . ' days of receipt.',
        ];

        $faq = trans('faq.items', [], $locale);
        foreach (is_array($faq) ? $faq : [] as $key => $item) {
            if (! isset($item['q'], $item['a'])) {
                continue;
            }
            $answer = $key === 'payment' ? Payments::textKey('faq.items.payment.a') : "faq.items.$key.a";
            $lines[] = 'Q: ' . __($item['q'], $params, $locale) . ' A: ' . __($answer, $params, $locale);
        }

        return implode("\n", $lines);
    }
}
