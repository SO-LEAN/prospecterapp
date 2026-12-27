<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Port;

use Prospecter\Core\Prospecting\Application\Agenda\OverlappingExchanges;
use Prospecter\Core\Prospecting\Domain\Model\Prospector;
use Prospecter\Core\Prospecting\Domain\Model\Slot;

interface OverlappingExchangesRetriever
{
    /**
     * Soonest first.
     */
    public function near(Prospector $holder, Slot $slot): OverlappingExchanges;
}
