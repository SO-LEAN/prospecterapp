<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Contract\Service\ViewPublicHolidays;

final readonly class ViewPublicHolidays
{
    public function __construct(
        public string $memberId,
        public int $year,
    ) {
    }
}
