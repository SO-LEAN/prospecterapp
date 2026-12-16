<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\SalesCalendar\SynchronizeSchoolHolidays;

use Prospecter\Core\Accounts\Application\Port\SchoolCalendar;
use Prospecter\Core\Accounts\Application\Port\SynchronizedSchoolHolidays;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;

/**
 * Replaces the synchronized school holidays with those the National Education publishes. When it does not answer,
 * nothing is replaced and the calendar keeps the last ones.
 */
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
