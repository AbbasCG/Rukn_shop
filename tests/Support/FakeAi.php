<?php

namespace Tests\Support;

use App\Support\Ai\Ai;
use App\Support\Ai\AiException;

/**
 * Stand-in for the AI service in tests: answers per task from a map
 * (array or closure receiving the call), and records every call.
 */
class FakeAi extends Ai
{
    /** @var list<array{task: string, system: string, content: array, schema: array}> */
    public array $calls = [];

    /** @param array<string, array|\Closure> $answers */
    public function __construct(public array $answers = [])
    {
    }

    public function json(string $task, string $system, array $content, array $schema): array
    {
        $this->calls[] = compact('task', 'system', 'content', 'schema');
        $answer = $this->answers[$task] ?? throw new AiException('failed');

        return $answer instanceof \Closure ? $answer(end($this->calls)) : $answer;
    }

    /** All text sent in the calls for $task, joined (for assertions). */
    public function prompt(string $task): string
    {
        return collect($this->calls)->where('task', $task)
            ->map(fn ($c) => $c['system'] . "\n" . collect($c['content'])->pluck('text')->filter()->implode("\n"))
            ->implode("\n---\n");
    }
}
