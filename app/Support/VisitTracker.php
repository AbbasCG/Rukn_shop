<?php

namespace App\Support;

use App\Models\Product;
use App\Models\Visit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Anonymous visitor statistics without cookies (like Plausible/Fathom).
 *
 * A visitor is recognised for one day only, by a hash of a random salt for
 * that day + IP address + browser string. The salt is never stored with the
 * data and expires after the day, so the hash cannot be traced back to a
 * person or linked across days. The IP address itself is never saved.
 */
class VisitTracker
{
    public const TIMEZONE = SalesReport::TIMEZONE;

    /** Crawlers, link previews, monitors and scripts. */
    private const BOTS = '/bot|crawl|spider|slurp|archiver|facebookexternalhit|meta-externalagent|embedly|preview|whatsapp|telegram|skype|monitor|uptime|pingdom|lighthouse|headless|phantom|selenium|puppeteer|playwright|curl|wget|python|httpclient|okhttp|java\/|go-http|axios|node-fetch|scrapy|feedfetcher|mediapartners|validator/i';

    /** Known sources: referrer host or utm_source pattern => name shown in the report. */
    private const SOURCES = [
        '/(^|\.)instagram\.com$|^ig$|^instagram$/' => 'Instagram',
        '/(^|\.)(facebook\.com|fb\.me|fb\.com)$|^fb$|^facebook$/' => 'Facebook',
        '/(^|\.)tiktok\.com$|^tiktok$/' => 'TikTok',
        '/(^|\.)snapchat\.com$|^snapchat$/' => 'Snapchat',
        '/(^|\.)pinterest\.[a-z.]+$|^pinterest$/' => 'Pinterest',
        '/(^|\.)(t\.co|twitter\.com|x\.com)$|^twitter$|^x$/' => 'X',
        '/(^|\.)(youtube\.com|youtu\.be)$|^youtube$/' => 'YouTube',
        '/(^|\.)(wa\.me|whatsapp\.com)$|^whatsapp$/' => 'WhatsApp',
        '/(^|\.)google\.[a-z.]+$|^google$/' => 'Google',
        '/(^|\.)bing\.com$|^bing$/' => 'Bing',
        '/(^|\.)duckduckgo\.com$/' => 'DuckDuckGo',
        '/(^|\.)(yahoo\.com|ecosia\.org|startpage\.com)$/' => 'Other search engine',
        '/^(newsletter|email|e-mail|mail)$/' => 'Newsletter',
    ];

    /** Called after every response (terminable middleware): records shop page views. */
    public static function pageView(Request $request, Response $response): void
    {
        $route = $request->route()?->getName();
        if (!$request->isMethod('GET') || $response->getStatusCode() !== 200 || !$route
            || !str_contains((string) $response->headers->get('Content-Type'), 'text/html')
            || str_starts_with($route, 'admin.') || $request->ajax() || $request->expectsJson()
            || self::isPrefetch($request) || !self::shouldCount($request)) {
            return;
        }

        $product = $request->route('product');
        self::store($request, 'pageview', [
            'route' => Str::limit($route, 60, ''),
            'path' => Str::limit('/' . ltrim($request->path(), '/'), 255, ''),
            'product_id' => $product instanceof Product ? $product->id : null,
        ]);
    }

    /** A shop event: "cart" (added to the cart) or "order" (order placed). */
    public static function event(Request $request, string $type): void
    {
        if (self::shouldCount($request)) {
            self::store($request, $type, ['route' => Str::limit((string) $request->route()?->getName(), 60, '')]);
        }
    }

    private static function shouldCount(Request $request): bool
    {
        $agent = (string) $request->userAgent();

        return $agent !== '' && !preg_match(self::BOTS, $agent)
            && !($request->user()?->canAccessAdmin());   // the owner and staff are not visitors
    }

    private static function isPrefetch(Request $request): bool
    {
        return str_contains(strtolower($request->header('Sec-Purpose', '') . $request->header('Purpose', '') . $request->header('X-Moz', '')), 'prefetch');
    }

    private static function store(Request $request, string $type, array $attributes): void
    {
        try {
            $now = now(self::TIMEZONE);
            $day = $now->toDateString();
            [$source, $medium, $campaign] = self::source($request);
            $visitor = self::visitor($request, $day);
            // No referrer on a later page (typed address, reload, app): not a new arrival.
            if ($source === 'direct' && Visit::where('day', $day)->where('visitor', $visitor)->exists()) {
                $source = null;
            }

            Visit::create($attributes + [
                'day' => $day,
                'visitor' => $visitor,
                'type' => $type,
                'locale' => app()->getLocale(),
                'source' => $source,
                'utm_medium' => $medium,
                'utm_campaign' => $campaign,
                'device' => self::device((string) $request->userAgent()),
                'country' => GeoIp::country($request),
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            // Statistics must never break the shop.
            report($e);
        }
    }

    /** 16 hex characters: one visitor on one day, unrecognisable after that. */
    public static function visitor(Request $request, string $day): string
    {
        $salt = Cache::remember('visits:salt:' . $day, now()->addHours(48), fn () => Str::random(40));

        return substr(hash('sha256', $salt . '|' . $request->ip() . '|' . $request->userAgent() . '|' . $request->getHost()), 0, 16);
    }

    /** @return array{0: ?string, 1: ?string, 2: ?string} source, utm_medium, utm_campaign */
    public static function source(Request $request): array
    {
        $utmSource = self::clean($request->query('utm_source'), 80);
        $medium = self::clean($request->query('utm_medium'), 80);
        $campaign = self::clean($request->query('utm_campaign'), 120);

        if ($utmSource !== null) {
            return [self::name(strtolower($utmSource)) ?? $utmSource, $medium, $campaign];
        }

        $host = strtolower((string) parse_url((string) $request->headers->get('referer'), PHP_URL_HOST));
        $host = preg_replace('/^(www|m|l|lm)\./', '', $host);
        if ($host === '') {
            return ['direct', $medium, $campaign];
        }
        if ($host === preg_replace('/^www\./', '', strtolower($request->getHost()))) {
            return [null, $medium, $campaign];      // moving around inside the shop
        }

        return [self::name($host) ?? Str::limit($host, 80, ''), $medium, $campaign];
    }

    private static function name(string $value): ?string
    {
        foreach (self::SOURCES as $pattern => $name) {
            if (preg_match($pattern, $value)) {
                return $name;
            }
        }

        return null;
    }

    private static function clean(mixed $value, int $max): ?string
    {
        if (!is_string($value)) {
            return null;
        }
        $value = trim(strip_tags($value));

        return $value === '' ? null : Str::limit($value, $max, '');
    }

    public static function device(string $agent): string
    {
        return match (true) {
            (bool) preg_match('/ipad|tablet|kindle|silk|playbook|(android(?!.*mobile))/i', $agent) => 'tablet',
            (bool) preg_match('/mobile|iphone|ipod|android|blackberry|opera mini|iemobile/i', $agent) => 'mobile',
            default => 'desktop',
        };
    }
}
