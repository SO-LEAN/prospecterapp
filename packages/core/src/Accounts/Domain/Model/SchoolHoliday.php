<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Domain\Model;

/**
 * A zone's school holidays, from their first day ("2027-02-20") until the day school starts again ("2027-03-08"), as
 * the National Education publishes them.
 */
final readonly class SchoolHoliday
{
    public function __construct(
        public SchoolBreak $break,
        public SchoolZone $zone,
        public string $from,
        public string $until,
    ) {
    }
}
