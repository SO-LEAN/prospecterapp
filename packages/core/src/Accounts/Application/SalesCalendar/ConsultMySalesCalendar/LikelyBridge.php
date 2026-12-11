<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\SalesCalendar\ConsultMySalesCalendar;

/**
 * A working day ("2026-05-15") between a public holiday and a weekend. Many people take it off.
 */
final readonly class LikelyBridge
{
    public function __construct(
        public string $day,
        public string $holiday,
    ) {
    }
}
