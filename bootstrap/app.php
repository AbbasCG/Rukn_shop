<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

// Load our localization helper before the application boots
require_once dirname(__DIR__) . '/app/Helpers/LocalizationHelper.php';

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Hostinger's CDN (and similar hosts) terminate HTTPS at their proxy and forward
        // over HTTP. Trusting it makes Laravel see the real scheme and client IP,
        // so generated URLs (canonical, sitemap, og:url, emails) use https and
        // rate limits apply per visitor instead of per proxy.
        $middleware->trustProxies(at: '*');

        // Mollie posts payment updates without a CSRF token; the controller
        // fetches the payment from the Mollie API instead of trusting the post.
        // The cart-reminder unsubscribe link is signed instead (mail apps post
        // to it for one-click unsubscribe, without a CSRF token).
        $middleware->validateCsrfTokens(except: ['payments/mollie/webhook', '*/cart-reminders/unsubscribe/*', '*/newsletter/unsubscribe/*']);

        // Not logged in on a page that needs it: to the login page in the
        // page's language (the default redirect lacks the {locale} part).
        $middleware->redirectGuestsTo(function (\Illuminate\Http\Request $request) {
            $locale = $request->route('locale');
            if (! in_array($locale, config('app.supported_locales', ['nl', 'ar', 'en']), true)) {
                $locale = config('app.locale', 'nl');
            }

            return route('login', ['locale' => $locale]);
        });

        // Shop details and policies saved in admin → Settings.
        $middleware->append(\App\Http\Middleware\ApplyShopSettings::class);

        // Anonymous visitor statistics (no cookies): counted after the response.
        $middleware->web(append: [\App\Http\Middleware\TrackVisit::class]);

        $middleware->alias([
            'isAdmin' => \App\Http\Middleware\IsAdmin::class,
            'adminSection' => \App\Http\Middleware\AdminSection::class,
            'locale.validate' => \App\Http\Middleware\ValidateLocale::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
