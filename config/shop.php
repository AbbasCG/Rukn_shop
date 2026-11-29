<?php

/*
| Store policies. The storefront texts (product page, FAQ, terms, cart)
| read these values, so changing them here keeps prices and promises in
| sync. Each value can be overridden from the server's .env file.
*/

return [
    // The legal identity of the shop, shown on the withdrawal form and legal
    // pages. Dutch law expects the business address (and KvK number) to be
    // shown to customers: fill these in in the server's .env file.
    'business' => [
        'name' => env('SHOP_BUSINESS_NAME', 'Rukn'),
        'address' => env('SHOP_BUSINESS_ADDRESS'),     // e.g. "Damrak 1, 1012 LG Amsterdam, Nederland"
        'kvk' => env('SHOP_BUSINESS_KVK'),             // Chamber of Commerce number
        'vat_id' => env('SHOP_BUSINESS_VAT_ID'),       // btw-id, e.g. NL001234567B01 (on invoices)
        'iban' => env('SHOP_BUSINESS_IBAN'),           // optional, shown on invoices
    ],

    // Shown in emails and used as Reply-To, so customers can simply reply.
    'contact_email' => env('SHOP_CONTACT_EMAIL', 'info@rukn.nl'),

    // Parcel carriers offered in the admin, with their track & trace page.
    // Placeholders: {code} tracking number, {country} 2-letter country code,
    // {postcode} postal code without spaces. A custom link entered on the
    // order always wins.
    'carriers' => [
        'postnl' => ['name' => 'PostNL', 'url' => 'https://jouw.postnl.nl/track-and-trace/{code}-{country}-{postcode}'],
        'dhl' => ['name' => 'DHL', 'url' => 'https://www.dhl.com/nl-nl/home/tracking/tracking-parcel.html?submit=1&tracking-id={code}'],
        'dpd' => ['name' => 'DPD', 'url' => 'https://tracking.dpd.de/status/nl_NL/parcel/{code}'],
        'ups' => ['name' => 'UPS', 'url' => 'https://www.ups.com/track?loc=nl_NL&tracknum={code}'],
        'gls' => ['name' => 'GLS', 'url' => 'https://gls-group.com/NL/nl/pakket-volgen?match={code}'],
        'other' => ['name' => null, 'url' => null],
    ],

    // Disk for uploaded images: "public" (server disk) or "r2" (Cloudflare R2).
    'media_disk' => env('SHOP_MEDIA_DISK', 'public'),

    // Social accounts linked in the footer. Leave one empty to hide its icon.
    'social' => [
        'instagram' => env('SHOP_SOCIAL_INSTAGRAM', 'https://www.instagram.com/rukn_30/'),
        'facebook' => env('SHOP_SOCIAL_FACEBOOK'),
        'x' => env('SHOP_SOCIAL_X'),
        'tiktok' => env('SHOP_SOCIAL_TIKTOK'),
    ],

    // Store staff are emailed about every new order.
    'order_notifications' => [
        // Comma-separated in SHOP_ORDER_NOTIFY_EMAILS; defaults to the contact address.
        'emails' => array_values(array_filter(array_map('trim', explode(',', (string) env('SHOP_ORDER_NOTIFY_EMAILS', env('SHOP_CONTACT_EMAIL', 'info@rukn.nl')))))),

        // Language of the staff email (nl/en/ar).
        'locale' => env('SHOP_ADMIN_LOCALE', 'ar'),

        // Products at or below this stock after an order are flagged in the email.
        'low_stock_threshold' => (int) env('SHOP_LOW_STOCK_THRESHOLD', 5),
    ],

    'payments' => [
        // Pay on delivery stays available next to online payment unless disabled.
        'cod_enabled' => (bool) env('SHOP_PAYMENT_COD', true),
    ],

    'shipping' => [
        // Flat shipping fee in EUR for orders below the free-shipping threshold.
        'flat_rate' => (float) env('SHOP_SHIPPING_FLAT_RATE', 4.95),

        // Orders with a subtotal at or above this amount (EUR) ship free.
        'free_threshold' => (float) env('SHOP_FREE_SHIPPING_THRESHOLD', 50),

        // Delivery time within the Netherlands, in business days.
        'delivery_days_min' => (int) env('SHOP_DELIVERY_DAYS_MIN', 1),
        'delivery_days_max' => (int) env('SHOP_DELIVERY_DAYS_MAX', 3),
    ],

    // VAT (btw) included in every consumer price. Dutch standard rate: 21%.
    'vat' => [
        'rate' => (float) env('SHOP_VAT_RATE', 21),
    ],

    'reviews' => [
        // Days after an order is marked "delivered" before the customer is
        // asked to review it.
        'request_after_days' => max(1, (int) env('SHOP_REVIEW_REQUEST_DAYS', 7)),
    ],

    // "You left something in your cart" emails to customers with an account
    // (they can turn them off). Hours after the last change to the cart.
    'cart_reminders' => [
        'enabled' => (bool) env('SHOP_CART_REMINDERS', true),
        'first_after_hours' => max(1, (int) env('SHOP_CART_REMINDER_FIRST_HOURS', 24)),
        'second_after_hours' => max(2, (int) env('SHOP_CART_REMINDER_SECOND_HOURS', 72)),
        // Carts untouched for longer than this are left alone.
        'max_age_days' => 14,
    ],

    // Newsletter: sent in batches from the scheduler, at most this many
    // emails per hour (shared hosting mail servers limit sending).
    'newsletter' => [
        'per_hour' => max(1, (int) env('SHOP_NEWSLETTER_PER_HOUR', 100)),
    ],

    // Anonymous visitor statistics (no cookies). The country database is
    // downloaded by `php artisan visitors:update-geoip`; the path is only
    // changed in tests.
    'visitors' => [
        'geoip_path' => null,
    ],

    'returns' => [
        // Days after delivery in which a customer may return an order.
        // Dutch/EU law requires at least 14 for online purchases.
        'days' => max(14, (int) env('SHOP_RETURN_DAYS', 14)),
    ],
];
