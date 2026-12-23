<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Agenda\ViewWorkInProgress;

use Prospecter\Core\Prospecting\Application\Agenda\WorkInProgress;

final class KeptWorkInProgress implements ViewWorkInProgressOutput
{
    public private(set) WorkInProgress $workInProgress;

    public function present(WorkInProgress $workInProgress): void
    {
        $this->workInProgress = $workInProgress;
    }
}
