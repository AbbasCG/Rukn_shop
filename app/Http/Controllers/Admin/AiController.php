<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Ai\Ai;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Admin → AI: the owner switches each AI feature on or off, sees today's
 * usage, and finds the AI tools (WhatsApp replies, ask your data, seasons).
 */
class AiController extends Controller
{
    public function index()
    {
        abort_unless(Ai::enabled(), 404);

        return view('admin.ai.index', [
            'features' => collect(Ai::FEATURES)->mapWithKeys(fn ($default, $key) => [$key => Ai::on($key)])->all(),
            'usedToday' => (int) Cache::get('ai-requests:' . now()->toDateString(), 0),
            'dailyLimit' => (int) config('services.anthropic.daily_limit'),
            'chatToday' => (int) Cache::get('ai-chat:' . now()->toDateString(), 0),
            'chatLimit' => (int) config('services.anthropic.chat_daily_limit'),
            'model' => (string) config('services.anthropic.model'),
        ]);
    }

    public function update(Request $request)
    {
        abort_unless(Ai::enabled(), 404);
        $request->validate(['features' => ['nullable', 'array']]);

        foreach (array_keys(Ai::FEATURES) as $feature) {
            Ai::set($feature, (bool) ($request->input("features.$feature") ?? false));
        }

        return back()->with('success', __('ai_tools.hub.saved'));
    }
}
