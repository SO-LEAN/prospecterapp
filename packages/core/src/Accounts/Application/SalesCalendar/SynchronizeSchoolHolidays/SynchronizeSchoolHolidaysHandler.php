<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\SalesCalendar\SynchronizeSchoolHolidays;

use Prospecter\Core\Accounts\Application\Port\SchoolCalendar;
use Prospecter\Core\Accounts\Application\Port\SynchronizedSchoolHolidays;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;

final readonly class SynchronizeSchoolHolidaysHandler implements CommandHandler
{
    public function __construct(private SchoolCalendar $schoolCalendar, private SynchronizedSchoolHolidays $synchronizedSchoolHolidays)
    {
    }

    public function __invoke(SynchronizeSchoolHolidays $command): void
    {
        $this->synchronizedSchoolHolidays->replaceWith($this->schoolCalendar->holidays(), $command->executedAt);
    }
}
