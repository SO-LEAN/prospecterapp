<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\SalesCalendar\SynchronizeSchoolHolidays;

final readonly class SynchronizeSchoolHolidays
{
    public function __construct(public \DateTimeImmutable $executedAt)
    {
    }
}
