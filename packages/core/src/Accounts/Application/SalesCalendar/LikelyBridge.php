<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\SalesCalendar;

final readonly class LikelyBridge
{
    public function __construct(
        public string $day,
        public string $holiday,
    ) {
    }
}
