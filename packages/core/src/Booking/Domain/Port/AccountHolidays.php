<?php

declare(strict_types=1);

namespace Prospecter\Core\Booking\Domain\Port;

use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * Port: the public holidays of a host's account, when the host may not be booked. The adapter translates them from
 * Accounts, the context that knows the account's region, through its published service `ConsultPublicHolidaysService`
 * (ADR 0089, 0248).
 */
interface AccountHolidays
{
    /**
     * @return list<string> the year's public holidays, YYYY-MM-DD
     */
    public function publicHolidaysOf(MemberId $host, int $year): array;
}
