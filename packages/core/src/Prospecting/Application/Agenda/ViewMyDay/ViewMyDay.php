<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Agenda\ViewMyDay;

final readonly class ViewMyDay
{
    /**
     * @param \DateTimeImmutable $from  the start of the day, at the reader's offset
     * @param \DateTimeImmutable $until the start of the next day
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
