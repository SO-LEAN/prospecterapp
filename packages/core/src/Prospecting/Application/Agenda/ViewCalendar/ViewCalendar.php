<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Agenda\ViewCalendar;

final readonly class ViewCalendar
{
    /**
     * @param \DateTimeImmutable $from  the start of the period's first day
     * @param \DateTimeImmutable $until the start of the day after the period's last day
     * @param \DateTimeImmutable $at    on the reader's clock
     */
    public function __construct(
        public string $prospectorId,
        public \DateTimeImmutable $from,
        public \DateTimeImmutable $until,
        public \DateTimeImmutable $at,
    ) {
    }
}
