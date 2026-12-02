<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Support\Ai\Ai;
use App\Support\Ai\AiException;
use App\Support\Ai\SeoWriter;
use Illuminate\Console\Command;

/**
 * Writes SEO texts and photo descriptions for every product that has none
 * yet (or for all with --all). Run once after adding products.
 */
class AiSeo extends Command
{
    protected $signature = 'ai:seo {--all : Rewrite products that already have SEO texts}';

    protected $description = 'Write SEO texts and photo descriptions with AI';

    public function handle(SeoWriter $writer): int
    {
        if (! Ai::enabled()) {
            $this->error('ANTHROPIC_API_KEY is not set.');

            return self::FAILURE;
        }

        $products = Product::query()
            ->when(! $this->option('all'), fn ($q) => $q->whereNull('seo'))
            ->with(['category', 'images'])
            ->orderBy('id')
            ->get();

        $done = 0;
        foreach ($products as $product) {
            try {
                $photos = $writer->apply($product);
                $done++;
                $this->line("✓ #{$product->id} {$product->baseText('name')} ({$photos} photos)");
            } catch (AiException $e) {
                $this->warn("✗ #{$product->id} {$product->baseText('name')}: {$e->getMessage()}");
            }
        }

        $this->info("{$done} of {$products->count()} products done.");

        return self::SUCCESS;
    }
}
