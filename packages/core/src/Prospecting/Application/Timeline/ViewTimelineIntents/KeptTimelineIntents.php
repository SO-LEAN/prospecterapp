<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Timeline\ViewTimelineIntents;

/**
 * Keeps the answer unchanged, for a client that reads it instead of showing it (ADR 0085).
 */
final class KeptTimelineIntents implements ViewTimelineIntentsOutput
{
    /**
     * @var list<string>
     */
    public private(set) array $possibleIntents = [];

    public function present(array $possibleIntents): void
    {
        $this->possibleIntents = $possibleIntents;
    }
}
