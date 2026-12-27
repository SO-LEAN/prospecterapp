<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Agenda\ViewWhatIsToProcess;

use Prospecter\Core\SharedKernel\Application\Handler\OutputPort;

interface ViewWhatIsToProcessOutput extends OutputPort
{
    public function present(WhatIsToProcess $toProcess): void;
}
