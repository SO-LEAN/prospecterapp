<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\Accounts\Application\Port\MySalesCalendarRetriever;
use Prospecter\Core\Accounts\Application\SalesCalendar\MySalesCalendar;
use Prospecter\Core\Accounts\Application\SalesCalendar\SchoolHolidaysInCalendar;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * Reads my account's postal code as the in-memory account retriever reads my account, and the school holidays last
 * synchronized, as the adapter does.
 */
final readonly class InMemoryMySalesCalendarRetriever implements MySalesCalendarRetriever
{
    public function __construct(
        private InMemoryMyAccountRetriever $myAccountRetriever,
        private InMemorySynchronizedSchoolHolidays $synchronizedSchoolHolidays,
    ) {
    }

    public function of(MemberId $me): MySalesCalendar
    {
        return new MySalesCalendar(
            $this->myAccountRetriever->of($me)->organizationPostalCode,
            array_map(SchoolHolidaysInCalendar::of(...), $this->synchronizedSchoolHolidays->all()),
        );
    }
}
