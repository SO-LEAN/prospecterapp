<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Agenda\ViewOverlappingExchanges;

use Prospecter\Core\Prospecting\Application\Agenda\OverlappingExchanges;

final class KeptOverlappingExchanges implements ViewOverlappingExchangesOutput
{
    public private(set) OverlappingExchanges $overlapping;

    public function present(OverlappingExchanges $overlapping): void
    {
        $this->overlapping = $overlapping;
    }
}
