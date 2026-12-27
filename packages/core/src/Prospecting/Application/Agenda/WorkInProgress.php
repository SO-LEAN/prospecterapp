<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Agenda;

final readonly class WorkInProgress
{
    public function __construct(
        public int $upcomingExchanges,
        public int $openToDos,
    ) {
    }
}
