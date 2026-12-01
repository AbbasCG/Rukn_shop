<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

/**
 * A discount code. Kind for now: free shipping, optionally only from a
 * minimum order amount (products subtotal, VAT included) and only within a
 * validity period (starts_on / ends_on, both inclusive, shop time zone).
 */
class Coupon extends Model
{
    public const TYPES = ['free_shipping'];

    /** Days start and end in the shop's time zone, not the server's (UTC). */
    public const TIMEZONE = 'Europe/Amsterdam';

    protected $fillable = ['code', 'type', 'min_order_amount', 'is_active', 'starts_on', 'ends_on', 'note'];

    protected $casts = [
        'min_order_amount' => 'decimal:2',
        'is_active' => 'boolean',
        'uses_count' => 'integer',
        'starts_on' => 'date',
        'ends_on' => 'date',
    ];

    /** Codes are case-insensitive and ignore spaces: " gratis " → "GRATIS". */
    public static function normalize(?string $code): string
    {
        return strtoupper(preg_replace('/\s+/', '', (string) $code));
    }

    public static function findByCode(?string $code): ?self
    {
        $code = self::normalize($code);

        return $code === '' ? null : self::where('code', $code)->first();
    }

    public function setCodeAttribute(?string $value): void
    {
        $this->attributes['code'] = self::normalize($value);
    }

    /** Whether the order subtotal is high enough for this code. */
    public function meetsMinimum(float $subtotal): bool
    {
        return $this->min_order_amount === null || $subtotal >= (float) $this->min_order_amount;
    }

    /** Today's date in the shop's time zone, as Y-m-d. */
    public static function today(): string
    {
        return CarbonImmutable::now(self::TIMEZONE)->toDateString();
    }

    public function hasStarted(): bool
    {
        return $this->starts_on === null || $this->starts_on->toDateString() <= self::today();
    }

    public function hasEnded(): bool
    {
        return $this->ends_on !== null && $this->ends_on->toDateString() < self::today();
    }

    /** Switched on and within its validity period. */
    public function isUsable(): bool
    {
        return $this->is_active && $this->hasStarted() && ! $this->hasEnded();
    }

    /** off | scheduled | expired | active, for the admin list. */
    public function state(): string
    {
        return match (true) {
            ! $this->is_active => 'off',
            $this->hasEnded() => 'expired',
            ! $this->hasStarted() => 'scheduled',
            default => 'active',
        };
    }
}
