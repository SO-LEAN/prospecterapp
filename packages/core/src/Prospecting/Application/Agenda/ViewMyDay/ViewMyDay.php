<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Agenda\ViewMyDay;

/**
 * Reads the prospector's day and what comes after it. The day runs from its start until the start of the next day,
 * at the reader's offset. The query tells what each exchange offers at the reading moment, and counts every exchange
 * still to come after it, beyond the next ones it lists.
 */
final readonly class ViewMyDay
{
    public function __construct(
        public string $prospectorId,
        public \DateTimeImmutable $from,
        public \DateTimeImmutable $until,
        public \DateTimeImmutable $at,
    ) {
    }
}
