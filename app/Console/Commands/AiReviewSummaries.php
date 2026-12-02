<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Support\Ai\Ai;
use App\Support\Ai\AiException;
use App\Support\Ai\ReviewAi;
use Illuminate\Console\Command;

/**
 * Writes the "what customers say" summary for every product with enough
 * approved reviews. New approvals refresh it by themselves; run this once
 * for the reviews that were approved before.
 */
class AiReviewSummaries extends Command
{
    protected $signature = 'ai:review-summaries';

    protected $description = 'Write "what customers say" summaries from approved reviews with AI';

    public function handle(ReviewAi $reviews): int
    {
        if (! Ai::enabled()) {
            $this->error('ANTHROPIC_API_KEY is not set.');

            return self::FAILURE;
        }

        $products = Product::query()
            ->whereHas('reviews', fn ($q) => $q->approved()->whereNotNull('comment')->where('comment', '!=', ''), '>=', ReviewAi::MIN_FOR_SUMMARY)
            ->orderBy('id')
            ->get();

        $done = 0;
        foreach ($products as $product) {
            try {
                $reviews->applySummary($product);
                $done++;
                $this->line("✓ #{$product->id} {$product->baseText('name')}");
            } catch (AiException $e) {
                $this->warn("✗ #{$product->id} {$product->baseText('name')}: {$e->getMessage()}");
            }
        }

        $this->info("{$done} of {$products->count()} products done.");

        return self::SUCCESS;
    }
}
