<?php

declare(strict_types=1);

namespace App\Accounts\SchoolCalendar;

use App\Shared\CommandBus;
use App\Shared\ScheduledTask;
use Prospecter\Core\Accounts\Application\Port\SynchronizedSchoolHolidays;
use Prospecter\Core\Accounts\Application\SalesCalendar\RenewSchoolHolidays\RenewSchoolHolidays;
use Symfony\Component\Clock\ClockInterface;

/**
 * Takes the school holidays from the National Education again once the last ones are six months old. An instance's
 * daily schedule runs it. A National Education that does not answer fails the task, and the next day tries again.
 */
final readonly class SchoolHolidaysRenewer implements ScheduledTask
{
    public function __construct(
        private CommandBus $commands,
        private SynchronizedSchoolHolidays $synchronizedSchoolHolidays,
        private ClockInterface $clock,
    ) {
    }

    public function name(): string
    {
        return 'renew-school-holidays';
    }

    public function run(): array
    {
        $now = $this->clock->now();
        $this->commands->dispatch(new RenewSchoolHolidays($now));

        return ['renewed' => $this->synchronizedSchoolHolidays->lastSynchronizedAt() == $now ? 1 : 0];
    }
}
