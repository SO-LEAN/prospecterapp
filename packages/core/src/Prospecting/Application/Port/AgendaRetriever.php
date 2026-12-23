<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Port;

use Prospecter\Core\Prospecting\Application\ExchangeInTimeline;
use Prospecter\Core\Prospecting\Domain\Model\Prospector;

interface AgendaRetriever
{
    /**
     * Oldest first.
     *
     * @return list<ExchangeInTimeline>
     */
    public function plannedBefore(Prospector $holder, \DateTimeImmutable $until): array;
}
