<?php

namespace App\Support;

use Illuminate\Http\Request;
use MaxMind\Db\Reader;

/**
 * Country of a visitor, for the statistics only (the IP address is not kept).
 *
 * 1. Cloudflare's CF-IPCountry header, when the shop runs behind Cloudflare.
 * 2. Otherwise the free "IP to Country Lite" database by DB-IP (CC BY 4.0),
 *    downloaded monthly by `php artisan visitors:update-geoip`.
 */
class GeoIp
{
    private static ?Reader $reader = null;

    private static bool $opened = false;

    public static function path(): string
    {
        return config('shop.visitors.geoip_path') ?: storage_path('app/geoip/country.mmdb');
    }

    public static function country(Request $request): ?string
    {
        $header = strtoupper((string) $request->header('CF-IPCountry'));
        if (preg_match('/^[A-Z]{2}$/', $header) && !in_array($header, ['XX', 'T1'], true)) {
            return $header;
        }

        try {
            $record = self::reader()?->get((string) $request->ip());
        } catch (\Throwable) {
            return null;
        }
        $code = strtoupper((string) ($record['country']['iso_code'] ?? ''));

        return preg_match('/^[A-Z]{2}$/', $code) ? $code : null;
    }

    private static function reader(): ?Reader
    {
        if (!self::$opened) {
            self::$opened = true;
            try {
                self::$reader = is_file(self::path()) ? new Reader(self::path()) : null;
            } catch (\Throwable $e) {
                report($e);
                self::$reader = null;
            }
        }

        return self::$reader;
    }

    /** For tests and after a new database is downloaded. */
    public static function reset(): void
    {
        self::$reader?->close();
        self::$reader = null;
        self::$opened = false;
    }
}
