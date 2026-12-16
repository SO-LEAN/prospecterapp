<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Port;

use Prospecter\Core\Accounts\Domain\Model\SchoolHoliday;

/**
 * The school holidays that the National Education publishes for mainland France's zones.
 */
interface SchoolCalendar
{
    /**
     * @return list<SchoolHoliday>
     *
     * @throws SchoolCalendarUnavailable
     */
    public function holidays(): array;
}
