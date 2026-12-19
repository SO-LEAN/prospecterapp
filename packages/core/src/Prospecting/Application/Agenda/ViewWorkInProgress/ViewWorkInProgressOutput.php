<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Agenda\ViewWorkInProgress;

use Prospecter\Core\Prospecting\Application\Agenda\WorkInProgress;
use Prospecter\Core\SharedKernel\Application\Handler\OutputPort;

interface ViewWorkInProgressOutput extends OutputPort
{
    public function present(WorkInProgress $workInProgress): void;
}
