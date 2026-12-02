<?php

namespace App\Console\Commands;

use App\Mail\WeeklyDigestMail;
use App\Support\Ai\AiException;
use App\Support\Ai\AiUsage;
use App\Support\Ai\DigestWriter;
use App\Support\Ai\ProductWriter;
use App\Support\WeeklyDigest;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

/**
 * Monday email to the shop staff with last week's numbers, plus an AI
 * summary when the AI key is set (the email also goes out without it).
 */
class SendWeeklyDigest extends Command
{
    protected $signature = 'shop:weekly-digest {--no-ai : Send the numbers without the AI summary}';

    protected $description = 'Email last week\'s summary to the shop staff';

    public function handle(DigestWriter $writer): int
    {
        $recipients = (array) config('shop.order_notifications.emails');
        if ($recipients === []) {
            $this->warn('No recipients (SHOP_ORDER_NOTIFY_EMAILS).');

            return self::SUCCESS;
        }

        $digest = WeeklyDigest::lastWeek();
        $facts = $digest->build();

        $ai = null;
        if (! $this->option('no-ai') && ProductWriter::enabled() && AiUsage::consume()) {
            try {
                $ai = $writer->write($facts, (string) (config('shop.order_notifications.locale') ?: config('app.locale')));
            } catch (AiException $e) {
                $this->warn('AI summary skipped: ' . $e->getMessage());
            }
        }

        Mail::to($recipients)->send(new WeeklyDigestMail($facts, $ai));
        $this->info("Weekly summary {$facts['from']} – {$facts['to']} queued for " . implode(', ', $recipients) . ($ai ? ' (with AI summary).' : '.'));

        return self::SUCCESS;
    }
}
