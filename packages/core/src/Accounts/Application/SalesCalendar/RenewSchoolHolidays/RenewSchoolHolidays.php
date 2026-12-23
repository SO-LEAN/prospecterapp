<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\SalesCalendar\RenewSchoolHolidays;

final readonly class RenewSchoolHolidays
{
    public function __construct(public \DateTimeImmutable $executedAt)
    {
    }
}
