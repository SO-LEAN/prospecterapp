<?php

declare(strict_types=1);

namespace App\Shared;

use Bref\Context\Context;
use Bref\Event\Handler;

/**
 * A failing task does not fail the invocation: the answer names it, and the function's logs keep the answer
 * (ADR 0161).
 */
final readonly class ScheduledTasksFunction implements Handler
{
    public function __construct(private ScheduledTasks $tasks)
    {
    }

    /**
     * @return array{ran: array<string, array<string, int>>, failed: list<string>}
     */
    public function handle(mixed $event, Context $context): array
    {
        return $this->tasks->run();
    }
}
