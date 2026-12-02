<?php

namespace App\Support\Ai;

use Anthropic\Client;

/**
 * One structured (JSON) Claude call, shared by the admin AI helpers.
 * Failures become an AiException with a short code: failed, busy, refused, unreadable.
 */
class Claude
{
    /**
     * @param  list<array<string, mixed>>  $content  user message blocks (text, images)
     * @param  array<string, mixed>  $schema  JSON schema of the answer
     */
    public static function json(string $system, array $content, array $schema): string
    {
        $client = new Client(apiKey: (string) config('services.anthropic.key'));

        try {
            $message = $client->beta->messages->create(
                model: (string) config('services.anthropic.model'),
                maxTokens: 16000,
                system: $system,
                messages: [['role' => 'user', 'content' => $content]],
                outputConfig: [
                    'effort' => 'medium',
                    'format' => ['type' => 'json_schema', 'schema' => $schema],
                ],
                // If the model declines, the server retries on a substitute model.
                fallbacks: 'default',
                betas: ['server-side-fallback-2026-07-01'],
            );
        } catch (\Anthropic\Core\Exceptions\APIStatusException $e) {
            report($e);
            throw new AiException($e->type?->value === 'rate_limit_error' ? 'busy' : 'failed', previous: $e);
        } catch (\Throwable $e) {
            report($e);
            throw new AiException('failed', previous: $e);
        }

        if ($message->stopReason === 'refusal') {
            throw new AiException('refused');
        }
        if ($message->stopReason === 'max_tokens') {
            throw new AiException('unreadable');
        }

        foreach ($message->content as $block) {
            if ($block->type === 'text') {
                return $block->text;
            }
        }

        throw new AiException('unreadable');
    }
}
