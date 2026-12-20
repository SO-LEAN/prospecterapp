<?php

declare(strict_types=1);

namespace App\Accounts\Persistence;

use Prospecter\Core\Accounts\Application\Port\MyAccountRetriever;
use Prospecter\Core\Accounts\Application\Port\MySalesCalendarRetriever;
use Prospecter\Core\Accounts\Application\Port\SynchronizedSchoolHolidays;
use Prospecter\Core\Accounts\Application\SalesCalendar\MySalesCalendar;
use Prospecter\Core\Accounts\Application\SalesCalendar\SchoolHolidaysInCalendar;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * Reads my account's postal code as `DynamoMyAccountRetriever` reads my account, and the school holidays that
 * `DynamoSynchronizedSchoolHolidays` keeps.
 */
final readonly class DynamoMySalesCalendarRetriever implements MySalesCalendarRetriever
{
    public function __construct(
        private MyAccountRetriever $myAccountRetriever,
        private SynchronizedSchoolHolidays $synchronizedSchoolHolidays,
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
