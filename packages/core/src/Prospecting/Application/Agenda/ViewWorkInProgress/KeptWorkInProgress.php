<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Agenda\ViewWorkInProgress;

use Prospecter\Core\Prospecting\Application\Agenda\WorkInProgress;

/**
 * Keeps the answer unchanged, for a client that reads it instead of showing it (ADR 0085).
 */
final class KeptWorkInProgress implements ViewWorkInProgressOutput
{
    public private(set) WorkInProgress $workInProgress;

    public function present(WorkInProgress $workInProgress): void
    {
        $this->workInProgress = $workInProgress;
    }
}
