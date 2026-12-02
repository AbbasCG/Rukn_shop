<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Support\Ai\Ai;
use App\Support\Ai\AiException;
use App\Support\Ai\AiUsage;
use App\Support\Ai\SeoWriter;
use App\Support\Ai\SocialWriter;
use Illuminate\Http\JsonResponse;

/**
 * AI tools on a saved product: SEO texts with photo descriptions, and
 * social media posts.
 */
class AiProductController extends Controller
{
    /** Writes and saves the SEO texts and photo descriptions; returns them for the form. */
    public function seo(string $locale, Product $product, SeoWriter $writer): JsonResponse
    {
        return $this->run(function () use ($product, $writer) {
            $photos = $writer->apply($product);

            return ['seo' => $product->fresh()->seo, 'photos' => $photos, 'message' => trans_choice('ai_tools.seo.done', $photos, ['count' => $photos])];
        });
    }

    /** Post ideas for Instagram/TikTok in three languages (not saved). */
    public function social(string $locale, Product $product, SocialWriter $writer): JsonResponse
    {
        return $this->run(fn () => $writer->write($product));
    }

    private function run(\Closure $work): JsonResponse
    {
        abort_unless(Ai::enabled(), 404);
        if (! AiUsage::consume()) {
            return response()->json(['message' => __('ai.writer.errors.daily_limit')], 429);
        }

        try {
            return response()->json($work());
        } catch (AiException $e) {
            $code = in_array($e->getMessage(), ['busy', 'refused', 'unreadable'], true) ? $e->getMessage() : 'failed';

            return response()->json(['message' => __('ai.writer.errors.' . $code)], 502);
        }
    }
}
