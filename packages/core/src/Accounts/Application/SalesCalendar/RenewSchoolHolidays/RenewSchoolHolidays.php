<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\SalesCalendar\RenewSchoolHolidays;

/**
 * The daily schedule takes the school holidays from the National Education again when the last ones grew old.
 */
final readonly class RenewSchoolHolidays
{
    public function __construct(public \DateTimeImmutable $executedAt)
    {
    }
}
