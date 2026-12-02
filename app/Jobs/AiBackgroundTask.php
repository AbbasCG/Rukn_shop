<?php

namespace App\Jobs;

use App\Models\ContactMessage;
use App\Models\IssueReport;
use App\Models\Product;
use App\Models\Review;
use App\Support\Ai\Ai;
use App\Support\Ai\AiException;
use App\Support\Ai\AiUsage;
use App\Support\Ai\IssueAi;
use App\Support\Ai\MessageAi;
use App\Support\Ai\ReviewAi;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * AI work that runs after the request, on the queue: checking a new review,
 * refreshing a product's review summary, sorting a contact message and
 * reading a problem report. Each step is skipped when its switch is off;
 * a failure only leaves the record without the AI note.
 */
class AiBackgroundTask implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /** Task => feature switch in admin → AI. */
    public const TASKS = [
        'review_check' => 'review_moderation',
        'review_summary' => 'review_summaries',
        'message' => 'message_priority',
        'issue' => 'issue_triage',
    ];

    public int $tries = 1;

    public function __construct(public string $task, public Model $model)
    {
    }

    /** Queue the task if its feature is on (cheap check before the queue). */
    public static function start(string $task, Model $model): void
    {
        if (Ai::on(self::TASKS[$task])) {
            static::dispatch($task, $model);
        }
    }

    public function handle(): void
    {
        if (! Ai::on(self::TASKS[$this->task])) {
            return;
        }

        // Too few reviews for a summary: clear it without asking the AI.
        if ($this->task === 'review_summary' && $this->model instanceof Product
            && $this->model->reviews()->approved()->whereNotNull('comment')->where('comment', '!=', '')->count() < ReviewAi::MIN_FOR_SUMMARY) {
            $this->model->forceFill(['review_summary' => null])->saveQuietly();

            return;
        }

        if ($this->task === 'review_check' && trim((string) $this->model->comment) === '') {
            return;
        }

        if (! AiUsage::consume()) {
            return;
        }

        try {
            match (true) {
                $this->task === 'review_check' && $this->model instanceof Review => app(ReviewAi::class)->applyCheck($this->model),
                $this->task === 'review_summary' && $this->model instanceof Product => app(ReviewAi::class)->applySummary($this->model),
                $this->task === 'message' && $this->model instanceof ContactMessage => app(MessageAi::class)->apply($this->model),
                $this->task === 'issue' && $this->model instanceof IssueReport => app(IssueAi::class)->apply($this->model),
            };
        } catch (AiException $e) {
            Log::warning('AI task failed', ['task' => $this->task, 'id' => $this->model->getKey(), 'reason' => $e->getMessage()]);
        }
    }
}
