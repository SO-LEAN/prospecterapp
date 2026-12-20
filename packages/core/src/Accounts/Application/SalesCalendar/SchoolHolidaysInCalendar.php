<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\SalesCalendar;

use Prospecter\Core\Accounts\Domain\Model\SchoolHoliday;

/**
 * A zone's school holidays (`winter`, zone `b`), from their first day until the day school starts again.
 */
final readonly class SchoolHolidaysInCalendar
{
    public function __construct(
        public string $holidays,
        public string $zone,
        public string $from,
        public string $until,
    ) {
    }

    public static function of(SchoolHoliday $holiday): self
    {
        return new self($holiday->break->value, $holiday->zone->value, $holiday->from, $holiday->until);
    }
}
