<?php

namespace App\Support;

use App\Models\AdminActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Records changes made in the admin panel (by the owner or staff) to the
 * shop's main records. Changes made by customers in the shop, by the
 * scheduler or from the command line are not recorded.
 */
class ActivityLog
{
    /** model class => short type used in the log and its translations */
    public const MODELS = [
        \App\Models\Product::class => 'product',
        \App\Models\ProductVariant::class => 'variant',
        \App\Models\ProductImage::class => 'image',
        \App\Models\Category::class => 'category',
        \App\Models\Order::class => 'order',
        \App\Models\OrderReturn::class => 'return',
        \App\Models\Coupon::class => 'coupon',
        \App\Models\Review::class => 'review',
        \App\Models\ContactMessage::class => 'message',
        \App\Models\Newsletter::class => 'newsletter',
        \App\Models\User::class => 'user',
    ];

    /** Never written to the log. */
    private const IGNORED = ['created_at', 'updated_at', 'remember_token', 'cart_reminder_for', 'cart_reminders_sent', 'last_sale_ended_at', 'regular_price_raised_at'];

    /** Shown as "changed" without the old and new value. */
    private const HIDDEN = ['password', 'email', 'phone', 'address', 'address_line1', 'address_line2', 'postal_code', 'city', 'avatar', 'two_factor_enabled_at', 'message', 'comment', 'body', 'long_description'];

    public static function register(): void
    {
        foreach (array_keys(self::MODELS) as $class) {
            $class::created(fn (Model $model) => self::record('created', $model));
            $class::updated(fn (Model $model) => self::record('updated', $model));
            $class::deleted(fn (Model $model) => self::record('deleted', $model));
        }
    }

    /** A change that is not one model, e.g. the whole size guide saved at once. */
    public static function note(string $action, string $type, ?string $label = null): void
    {
        if (!self::inAdminPanel()) {
            return;
        }
        $user = auth()->user();
        AdminActivity::create(['user_id' => $user->id, 'user_name' => $user->name, 'action' => $action, 'subject_type' => $type, 'subject_label' => $label]);
    }

    private static function inAdminPanel(): bool
    {
        $user = auth()->user();
        $route = request()->route()?->getName();

        return $user && $user->canAccessAdmin() && $route && str_starts_with($route, 'admin.');
    }

    public static function record(string $action, Model $model): void
    {
        if (!self::inAdminPanel()) {
            return;
        }
        $user = auth()->user();

        $changes = null;
        if ($action === 'updated') {
            $changes = self::changes($model);
            if ($changes === []) {
                return;
            }
        }

        AdminActivity::create([
            'user_id' => $user->id,
            'user_name' => $user->name,
            'action' => $action,
            'subject_type' => self::MODELS[$model::class] ?? Str::snake(class_basename($model)),
            'subject_id' => $model->getKey(),
            'subject_label' => Str::limit(self::label($model), 180),
            'changes' => $changes,
        ]);
    }

    /** @return array<string, array{0: mixed, 1: mixed}|null> field => [old, new], or null when hidden */
    private static function changes(Model $model): array
    {
        $changes = [];
        foreach (array_keys($model->getChanges()) as $field) {
            if (in_array($field, self::IGNORED, true)) {
                continue;
            }
            $changes[$field] = in_array($field, self::HIDDEN, true)
                ? null
                : [self::value($model->getRawOriginal($field), $model, $field), self::value($model->getAttributes()[$field] ?? null, $model, $field)];
        }

        return $changes;
    }

    private static function value(mixed $raw, Model $model, string $field): mixed
    {
        if ($raw === null || is_bool($raw) || is_int($raw) || is_float($raw)) {
            return $raw;
        }
        $raw = (string) $raw;
        // Lists stored as JSON (permissions, sizes): show them as text.
        if (in_array($model->getCasts()[$field] ?? null, ['array', 'json'], true)) {
            $decoded = json_decode($raw, true);
            if (is_array($decoded) && array_is_list($decoded) && array_filter($decoded, 'is_scalar') === $decoded) {
                return implode(', ', $decoded);
            }

            return null;   // translations or other structures: just "changed"
        }

        return Str::limit(strip_tags($raw), 120);
    }

    private static function label(Model $model): string
    {
        return match (true) {
            $model instanceof \App\Models\Order => $model->number,
            $model instanceof \App\Models\OrderReturn => (string) ($model->credit_note_number ?: '#' . $model->id),
            $model instanceof \App\Models\Coupon => (string) $model->code,
            $model instanceof \App\Models\ProductVariant => trim(($model->product?->name ?? '') . ' ' . $model->size . ' ' . $model->color_key),
            $model instanceof \App\Models\ProductImage => (string) ($model->product?->name ?? '#' . $model->id),
            $model instanceof \App\Models\Review => trim(($model->product?->name ?? '') . ' · ' . $model->rating . '★'),
            $model instanceof \App\Models\ContactMessage => trim($model->name . ' · ' . $model->subject),
            $model instanceof \App\Models\Newsletter => (string) ($model->subject['nl'] ?? '#' . $model->id),
            default => (string) ($model->name ?? '#' . $model->getKey()),
        };
    }
}
