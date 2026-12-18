<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Agenda;

/**
 * What a member still has in progress: the exchanges they have planned from now on, booked appointments included, and
 * the to-dos they have not done yet. An administrator reads it before removing the member (ADR 0075).
 */
final readonly class WorkInProgress
{
    public function __construct(
        public int $upcomingExchanges,
        public int $openToDos,
    ) {
    }
}
