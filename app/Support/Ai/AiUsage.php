<?php

namespace App\Support\Ai;

use Illuminate\Support\Facades\Cache;

/**
 * Cost guard shared by every AI helper in the admin panel: a fixed number of
 * requests per day for the whole panel (services.anthropic.daily_limit).
 */
class AiUsage
{
    /** Count one request; false when today's limit is already reached. */
    public static function consume(): bool
    {
        return self::take('ai-requests', (int) config('services.anthropic.daily_limit'));
    }

    /** The same for the shop's chat assistant, which has its own budget. */
    public static function consumeChat(): bool
    {
        return self::take('ai-chat', (int) config('services.anthropic.chat_daily_limit'));
    }

    private static function take(string $prefix, int $limit): bool
    {
        $key = $prefix . ':' . now()->toDateString();
        $used = (int) Cache::get($key, 0);
        if ($used >= $limit) {
            return false;
        }
        Cache::put($key, $used + 1, now()->endOfDay());

        return true;
    }
}
