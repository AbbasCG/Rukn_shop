<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Ai\Ai;
use App\Support\Ai\AiException;
use App\Support\Ai\AiUsage;
use App\Support\Ai\DataAnswerer;
use App\Support\Ai\NewsletterWriter;
use App\Support\Ai\SeasonPlanner;
use App\Support\Ai\WhatsAppDrafter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Admin AI tools that are not tied to one record: the newsletter writer,
 * WhatsApp replies, "ask your data" and the season planner.
 */
class AiToolsController extends Controller
{
    public function newsletter(Request $request, NewsletterWriter $writer): JsonResponse
    {
        $validated = $request->validate([
            'brief' => ['required', 'string', 'min:3', 'max:2000'],
            'products' => ['nullable', 'array', 'max:12'],
            'products.*' => ['integer'],
        ]);

        return $this->run(fn () => $writer->write($validated['brief'], array_map('intval', $validated['products'] ?? [])));
    }

    public function whatsappPage()
    {
        abort_unless(Ai::enabled(), 404);

        return view('admin.ai.whatsapp');
    }

    public function whatsapp(Request $request, WhatsAppDrafter $drafter): JsonResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'min:2', 'max:3000'],
            'order' => ['nullable', 'string', 'max:20'],
        ]);

        return $this->run(fn () => $drafter->draft($validated['message'], $validated['order'] ?? null));
    }

    public function askPage()
    {
        abort_unless(Ai::enabled(), 404);

        return view('admin.ai.ask');
    }

    public function ask(Request $request, DataAnswerer $answerer): JsonResponse
    {
        $validated = $request->validate(['question' => ['required', 'string', 'min:3', 'max:500']]);

        return $this->run(fn () => $answerer->answer($validated['question']));
    }

    public function seasonsPage(SeasonPlanner $planner)
    {
        abort_unless(Ai::enabled(), 404);

        return view('admin.ai.seasons', ['plan' => $planner->cached()]);
    }

    public function seasons(SeasonPlanner $planner): JsonResponse
    {
        return $this->run(fn () => $planner->plan());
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
