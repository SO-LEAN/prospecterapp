<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Agenda\ConsultWorkInProgress;

use Prospecter\Core\Prospecting\Application\Agenda\WorkInProgress;
use Prospecter\Core\SharedKernel\Application\Handler\OutputPort;

interface ConsultWorkInProgressOutput extends OutputPort
{
    public function present(WorkInProgress $workInProgress): void;
}
