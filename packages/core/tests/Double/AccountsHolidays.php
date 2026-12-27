<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\Accounts\Contract\Service\ViewPublicHolidays\KeptPublicHolidays;
use Prospecter\Core\Accounts\Contract\Service\ViewPublicHolidays\ViewPublicHolidays;
use Prospecter\Core\Accounts\Contract\Service\ViewPublicHolidays\ViewPublicHolidaysService;
use Prospecter\Core\Booking\Domain\Port\AccountHolidays;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * Anticorruption layer of the API, in the scenarios (ADR 0089, 0223, 0248). Booking learns from Accounts the public holidays of a host's account.
 */
final readonly class AccountsHolidays implements AccountHolidays
{
    public function __construct(private ViewPublicHolidaysService $viewPublicHolidaysService)
    {
    }

    public function publicHolidaysOf(MemberId $host, int $year): array
    {
        $kept = new KeptPublicHolidays();
        ($this->viewPublicHolidaysService)(new ViewPublicHolidays($host->value, $year), $kept);

        return $kept->days;
    }
}
