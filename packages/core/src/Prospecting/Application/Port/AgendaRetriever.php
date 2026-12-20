<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Port;

use Prospecter\Core\Prospecting\Application\ExchangeInTimeline;
use Prospecter\Core\Prospecting\Domain\Model\Prospector;

/**
 * Reads the exchanges a prospector planned without restoring them (ADR 0088). Each exchange reads as the prospector
 * may read it (`ExchangeReading`).
 */
interface AgendaRetriever
{
    /**
     * Returns the exchanges the prospector planned that start before `until`, oldest first.
     *
     * @return list<ExchangeInTimeline>
     */
    public function plannedBefore(Prospector $holder, \DateTimeImmutable $until): array;
}
