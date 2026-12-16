<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\SalesCalendar\RenewSchoolHolidays;

use Prospecter\Core\Accounts\Application\Port\SchoolCalendar;
use Prospecter\Core\Accounts\Application\Port\SynchronizedSchoolHolidays;
use Prospecter\Core\Accounts\Domain\Rule\SchoolHolidaysRenewal;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;

/**
 * Takes the school holidays from the National Education again once the last ones are six months old, as
 * `SchoolHolidaysRenewal` says. Until then, it calls nobody.
 */
final readonly class RenewSchoolHolidaysHandler implements CommandHandler
{
    public function __construct(private SchoolCalendar $schoolCalendar, private SynchronizedSchoolHolidays $synchronizedSchoolHolidays)
    {
    }

    public function __invoke(RenewSchoolHolidays $command): void
    {
        if (!SchoolHolidaysRenewal::isDue($this->synchronizedSchoolHolidays->lastSynchronizedAt(), $command->executedAt)) {
            return;
        }

        $this->synchronizedSchoolHolidays->replaceWith($this->schoolCalendar->holidays(), $command->executedAt);
    }
}
