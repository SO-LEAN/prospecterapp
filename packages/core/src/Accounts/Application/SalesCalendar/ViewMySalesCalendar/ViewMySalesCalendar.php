<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\SalesCalendar\ViewMySalesCalendar;

/**
 * My account's sales calendar over a year, or over one of its months when the query names it.
 */
final readonly class ViewMySalesCalendar
{
    public function __construct(
        public string $memberId,
        public int $year,
        public ?int $month = null,
    ) {
    }
}
