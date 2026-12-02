<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Support\Ai\AiException;
use App\Support\Ai\AiUsage;
use App\Support\Ai\ProductWriter;
use App\Support\Ai\ReplyDrafter;
use Illuminate\Http\JsonResponse;

/**
 * "Suggest a reply" on a contact message: a draft only; the team member
 * edits it and sends it from their own email.
 */
class ContactReplyController extends Controller
{
    public function store(string $locale, ContactMessage $message, ReplyDrafter $drafter): JsonResponse
    {
        abort_unless(ProductWriter::enabled(), 404);

        if (! AiUsage::consume()) {
            return response()->json(['message' => __('ai.writer.errors.daily_limit')], 429);
        }

        try {
            $draft = $drafter->draft($message);
        } catch (AiException $e) {
            $code = in_array($e->getMessage(), ['busy', 'refused', 'unreadable'], true) ? $e->getMessage() : 'failed';

            return response()->json(['message' => __('ai.writer.errors.' . $code)], 502);
        }

        return response()->json($draft + [
            'category_label' => __('ai.reply.categories.' . $draft['category']),
        ]);
    }
}
