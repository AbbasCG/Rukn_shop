<?php

namespace App\Http\Middleware;

use App\Support\VisitTracker;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Counts shop page views after the page has been sent (no cookies). */
class TrackVisit
{
    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        VisitTracker::pageView($request, $response);
    }
}
