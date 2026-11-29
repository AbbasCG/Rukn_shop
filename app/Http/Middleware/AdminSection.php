<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * One section of the admin panel: adminSection:orders, adminSection:products, ...
 * "owner" is for the shop owner only (users and staff, background emails,
 * the activity log).
 */
class AdminSection
{
    public function handle(Request $request, Closure $next, string $section): Response
    {
        $user = $request->user();
        $allowed = $section === 'owner' ? $user?->isAdmin() : $user?->canManage($section);

        abort_unless($allowed, 403);

        return $next($request);
    }
}
