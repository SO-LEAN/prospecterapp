<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\SalesCalendar\ConsultMySalesCalendar;

/**
 * A public holiday on its day ("2026-04-03"). A regional holiday applies only in the account's region (Alsace-Moselle).
 */
final readonly class HolidayInCalendar
{
    public function __construct(
        public string $day,
        public string $holiday,
        public bool $regional,
    ) {
    }
}
