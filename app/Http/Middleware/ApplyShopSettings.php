<?php

namespace App\Http\Middleware;

use App\Support\ShopSettings;
use Closure;
use Illuminate\Http\Request;

/** Uses the values from admin → Settings instead of the .env defaults. */
class ApplyShopSettings
{
    public function handle(Request $request, Closure $next)
    {
        ShopSettings::apply();

        return $next($request);
    }
}
