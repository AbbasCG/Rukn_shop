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
        $key = 'ai-requests:' . now()->toDateString();
        $used = (int) Cache::get($key, 0);
        if ($used >= (int) config('services.anthropic.daily_limit')) {
            return false;
        }
        Cache::put($key, $used + 1, now()->endOfDay());

        return true;
    }
}
