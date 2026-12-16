<?php

declare(strict_types=1);

namespace Prospecter\Core\Booking\Domain\Service;

use Prospecter\Core\Booking\Domain\Port\AccountHolidays;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * The public holidays of a host's account that a booking page's slots may reach from a given moment.
 */
final readonly class HostHolidays
{
    public function __construct(private AccountHolidays $accountHolidays)
    {
    }

    /**
     * The year of the moment and the next: the slots' 14 days never reach further, whatever the host's clock.
     *
     * @return list<string> YYYY-MM-DD
     */
    public function ahead(MemberId $host, \DateTimeImmutable $at): array
    {
        $year = (int) $at->format('Y');

        return [...$this->accountHolidays->publicHolidaysOf($host, $year), ...$this->accountHolidays->publicHolidaysOf($host, $year + 1)];
    }
}
