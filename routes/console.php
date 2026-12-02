<?php

use Illuminate\Support\Facades\Schedule;

/*
| Scheduled tasks. On Hostinger a single cron job runs "php artisan
| schedule:run" every minute (see README); it starts everything below.
*/

// Send the queued emails (shared hosting cannot keep a worker running).
Schedule::command('queue:work --stop-when-empty --max-time=50 --tries=4')
    ->everyMinute()
    ->withoutOverlapping(5);

// Ask buyers for a review a few days after delivery.
Schedule::command('reviews:send-requests')->hourly()->withoutOverlapping();

// Delete old "email me when it is back" requests (privacy policy: 30 days
// after the email, 180 days when the item never came back), old newsletter
// sign-ups, admin activity older than a year and anonymous visit counts
// older than 25 months.
Schedule::command('model:prune', ['--model' => [\App\Models\StockNotification::class, \App\Models\NewsletterSubscriber::class, \App\Models\AdminActivity::class, \App\Models\Visit::class]])->daily();

// Remind customers with an account about what they left in their cart.
Schedule::command('cart:send-reminders')->hourly()->withoutOverlapping();

// Newsletters go out in batches (SHOP_NEWSLETTER_PER_HOUR).
Schedule::command('newsletter:send-batch')->everyFiveMinutes()->withoutOverlapping();

// Monday morning summary of last week for the staff (with an AI summary when the key is set).
Schedule::command('shop:weekly-digest')->weeklyOn(1, '08:00')->timezone('Europe/Amsterdam')->withoutOverlapping();

// Country lookup for the visitor statistics (free DB-IP Lite database, monthly).
Schedule::command('visitors:update-geoip')->monthlyOn(3, '04:17');
