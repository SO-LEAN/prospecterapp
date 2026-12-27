<?php

declare(strict_types=1);

namespace Prospecter\Core\Booking\Domain\Port;

use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

interface AccountHolidays
{
    /**
     * @return list<string> YYYY-MM-DD
     */
    public function publicHolidaysOf(MemberId $host, int $year): array;
}
