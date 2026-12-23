<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\SalesCalendar\ViewMySalesCalendar;

final readonly class ViewMySalesCalendar
{
    public function __construct(
        public string $memberId,
        public int $year,
        public ?int $month = null,
    ) {
    }
}
