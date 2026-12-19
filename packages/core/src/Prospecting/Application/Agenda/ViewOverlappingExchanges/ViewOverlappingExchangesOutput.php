<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Agenda\ViewOverlappingExchanges;

use Prospecter\Core\SharedKernel\Application\Handler\OutputPort;

interface ViewOverlappingExchangesOutput extends OutputPort
{
    public function present(OverlappingExchanges $overlapping): void;
}
