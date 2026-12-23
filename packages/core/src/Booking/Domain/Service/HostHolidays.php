<?php

declare(strict_types=1);

namespace Prospecter\Core\Booking\Domain\Service;

use Prospecter\Core\Booking\Domain\Port\AccountHolidays;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

final readonly class HostHolidays
{
    public function __construct(private AccountHolidays $accountHolidays)
    {
    }

    /**
     * @return list<string> YYYY-MM-DD
     */
    public function ahead(MemberId $host, \DateTimeImmutable $at): array
    {
        $year = (int) $at->format('Y');

        return [...$this->accountHolidays->publicHolidaysOf($host, $year), ...$this->accountHolidays->publicHolidaysOf($host, $year + 1)];
    }
}
