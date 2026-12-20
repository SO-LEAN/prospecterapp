<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Port;

use Prospecter\Core\Prospecting\Application\Agenda\OverlappingExchanges;
use Prospecter\Core\Prospecting\Domain\Model\Prospector;
use Prospecter\Core\Prospecting\Domain\Model\Slot;

/**
 * Reads the exchanges a prospector planned near a slot without restoring them (ADR 0088). Each exchange reads as the
 * prospector may read it (`ExchangeReading`).
 */
interface OverlappingExchangesRetriever
{
    /**
     * Returns the exchanges the prospector planned that start after the earliest start of an overlap and before the
     * slot's end, soonest first, with who they are with. It leaves out an exchange with an organization no longer known.
     */
    public function near(Prospector $holder, Slot $slot): OverlappingExchanges;
}
