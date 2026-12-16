<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\SalesCalendar\SynchronizeSchoolHolidays;

/**
 * Takes the school holidays from the National Education now. Every account reads them.
 */
final readonly class SynchronizeSchoolHolidays
{
    public function __construct(public \DateTimeImmutable $executedAt)
    {
    }
}
