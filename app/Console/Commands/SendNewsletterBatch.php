<?php

namespace App\Console\Commands;

use App\Support\Newsletters;
use Illuminate\Console\Command;

/** Sends the next batch of any newsletter that is going out (every 5 minutes). */
class SendNewsletterBatch extends Command
{
    protected $signature = 'newsletter:send-batch';

    protected $description = 'Send the next batch of newsletters that are being sent';

    public function handle(): int
    {
        $this->info('Newsletter emails queued: ' . Newsletters::sendBatches() . '.');

        return self::SUCCESS;
    }
}
