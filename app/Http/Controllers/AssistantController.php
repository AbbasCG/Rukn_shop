<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Support\Ai\Ai;
use App\Support\Ai\AiException;
use App\Support\Ai\AiUsage;
use App\Support\Ai\ShopAssistant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The shopping assistant chat in the shop. The conversation lives in the
 * visitor's browser; nothing is stored on the server.
 */
class AssistantController extends Controller
{
    public function reply(Request $request, string $locale, ShopAssistant $assistant): JsonResponse
    {
        abort_unless(Ai::on('assistant'), 404);

        $validated = $request->validate([
            'messages' => ['required', 'array', 'min:1', 'max:30'],
            'messages.*.role' => ['required', 'in:user,assistant'],
            'messages.*.content' => ['required', 'string', 'max:1000'],
        ]);
        $messages = array_values($validated['messages']);
        abort_unless(end($messages)['role'] === 'user', 422);

        if (! AiUsage::consumeChat()) {
            return response()->json(['message' => __('ai_tools.assistant.busy'), 'handoff' => true], 429);
        }

        try {
            $answer = $assistant->reply($messages, app()->getLocale());
        } catch (AiException) {
            return response()->json(['message' => __('ai_tools.assistant.failed'), 'handoff' => true], 502);
        }

        $products = Product::query()->where('is_active', true)->whereIn('id', $answer['products'])->get()
            ->sortBy(fn ($p) => array_search($p->id, $answer['products'], true))
            ->map(fn (Product $p) => [
                'name' => $p->name,
                'price' => money($p->priceRange()[0]),
                'url' => r('products.show', $p),
                'image' => $p->primaryImageUrl(),
            ])->values();

        return response()->json([
            'reply' => $answer['reply'],
            'products' => $products,
            'handoff' => $answer['handoff'],
        ]);
    }
}
