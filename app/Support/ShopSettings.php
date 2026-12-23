<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Shop details and policies the owner changes in admin → Settings.
 *
 * config/shop.php (with the .env values) stays the default; only values that
 * differ from it are stored, and apply() lays them over the config. The rest
 * of the code keeps reading config('shop.…').
 *
 * apply() runs per web request and per artisan command, never in a service
 * provider: "config:cache" boots the providers, so the stored values would
 * end up in the cached config as if they came from .env.
 */
class ShopSettings
{
    private const KEY = 'shop';

    /** Config paths currently overridden => their value from .env. */
    private const BASE = 'shop_env';

    /** form field => [config path, type] */
    public const FIELDS = [
        'business_name' => ['shop.business.name', 'string'],
        'business_address' => ['shop.business.address', 'string'],
        'business_kvk' => ['shop.business.kvk', 'string'],
        'business_vat_id' => ['shop.business.vat_id', 'string'],
        'business_iban' => ['shop.business.iban', 'string'],
        'contact_email' => ['shop.contact_email', 'string'],
        'notify_emails' => ['shop.order_notifications.emails', 'list'],
        'low_stock_threshold' => ['shop.order_notifications.low_stock_threshold', 'int'],
        'shipping_flat_rate' => ['shop.shipping.flat_rate', 'float'],
        'shipping_free_threshold' => ['shop.shipping.free_threshold', 'float'],
        'delivery_days_min' => ['shop.shipping.delivery_days_min', 'int'],
        'delivery_days_max' => ['shop.shipping.delivery_days_max', 'int'],
        'return_days' => ['shop.returns.days', 'int'],
        'cod_enabled' => ['shop.payments.cod_enabled', 'bool'],
        'social_instagram' => ['shop.social.instagram', 'string'],
        'social_facebook' => ['shop.social.facebook', 'string'],
        'social_x' => ['shop.social.x', 'string'],
        'social_tiktok' => ['shop.social.tiktok', 'string'],
    ];

    public static function apply(): void
    {
        // Before the first migration (or without a database) the .env values count.
        $stored = rescue(fn () => json_decode((string) Setting::get(self::KEY), true), null, false);
        $stored = is_array($stored) ? array_intersect_key($stored, self::FIELDS) : [];

        // Undo an earlier apply() in this process first.
        config(config(self::BASE, []));

        $base = [];
        foreach ($stored as $field => $value) {
            [$path, $type] = self::FIELDS[$field];
            $base[$path] = config($path);
            config([$path => self::cast($value, $type)]);
        }
        config([self::BASE => $base]);
    }

    /** The values in use now, for the form. */
    public static function current(): array
    {
        return array_map(fn ($field) => config($field[0]), self::FIELDS);
    }

    /**
     * Store the form's values and use them right away.
     *
     * @return list<string> the fields that changed
     */
    public static function save(array $values): array
    {
        $env = config(self::BASE, []);
        $store = [];
        $changed = [];

        foreach (self::FIELDS as $field => [$path, $type]) {
            $now = self::cast(config($path), $type);
            $new = array_key_exists($field, $values) ? self::cast($values[$field], $type) : $now;
            $default = self::cast(array_key_exists($path, $env) ? $env[$path] : config($path), $type);

            if ($new !== $default) {
                $store[$field] = $new;
            }
            if ($new !== $now) {
                $changed[] = $field;
            }
        }

        Setting::put(self::KEY, json_encode($store, JSON_UNESCAPED_UNICODE));
        self::apply();

        return $changed;
    }

    /**
     * What the shop needs before it can sell: key => done. The optional ones
     * are in OPTIONAL.
     *
     * @return array<string, bool>
     */
    public static function checklist(): array
    {
        $active = fn () => \App\Models\Product::query()->where('is_active', true);

        return [
            'address' => filled(config('shop.business.address')),
            'kvk' => filled(config('shop.business.kvk')),
            'vat_id' => filled(config('shop.business.vat_id')),
            'products' => $active()->exists(),
            'photos' => $active()->exists() && ! $active()->whereDoesntHave('images')->where(fn ($q) => $q->whereNull('image_url')->orWhere('image_url', ''))->exists(),
            // A Mollie test key accepts no real money.
            'mollie' => Payments::onlineEnabled() && ! str_starts_with((string) config('services.mollie.key'), 'test_'),
            'mail' => ! in_array(config('mail.default'), [null, 'log', 'array'], true),
            'iban' => filled(config('shop.business.iban')),
            'two_factor' => (bool) auth()->user()?->usesTwoFactor(),
        ];
    }

    /** Recommended, but the shop can sell without them. */
    public const OPTIONAL = ['mollie', 'iban', 'two_factor'];

    /** Number of required steps still open. */
    public static function openSteps(): int
    {
        return count(array_filter(array_diff_key(self::checklist(), array_flip(self::OPTIONAL)), fn ($done) => ! $done));
    }

    public static function validIban(string $iban): bool
    {
        if (! preg_match('/^[A-Z]{2}\d{2}[A-Z0-9]{11,30}$/', $iban)) {
            return false;
        }
        $digits = preg_replace_callback('/[A-Z]/', fn ($m) => (string) (ord($m[0]) - 55), substr($iban, 4) . substr($iban, 0, 4));
        $rest = 0;
        foreach (str_split($digits) as $digit) {
            $rest = ($rest * 10 + (int) $digit) % 97;
        }

        return $rest === 1;
    }

    private static function cast(mixed $value, string $type): mixed
    {
        return match ($type) {
            'int' => (int) $value,
            'float' => round((float) $value, 2),
            'bool' => (bool) $value,
            'list' => array_values(array_filter((array) $value)),
            default => filled($value) ? (string) $value : null,
        };
    }
}
