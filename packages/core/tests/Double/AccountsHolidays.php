<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\Accounts\Contract\Service\ConsultPublicHolidays\ConsultPublicHolidays;
use Prospecter\Core\Accounts\Contract\Service\ConsultPublicHolidays\ConsultPublicHolidaysService;
use Prospecter\Core\Accounts\Contract\Service\ConsultPublicHolidays\KeptPublicHolidays;
use Prospecter\Core\Booking\Domain\Port\AccountHolidays;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * Anticorruption layer of the API, in the scenarios (ADR 0089, 0223, 0248). Booking learns from Accounts the public holidays of a host's account.
 */
final readonly class AccountsHolidays implements AccountHolidays
{
    public function __construct(private ConsultPublicHolidaysService $consultPublicHolidaysService)
    {
    }

    public function publicHolidaysOf(MemberId $host, int $year): array
    {
        $kept = new KeptPublicHolidays();
        ($this->consultPublicHolidaysService)(new ConsultPublicHolidays($host->value, $year), $kept);

        return $kept->days;
    }
}
