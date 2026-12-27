<?php

declare(strict_types=1);

namespace App\Accounts\SchoolCalendar;

use App\Shared\CommandBus;
use App\Shared\ScheduledTask;
use Prospecter\Core\Accounts\Application\Port\SynchronizedSchoolHolidays;
use Prospecter\Core\Accounts\Application\SalesCalendar\RenewSchoolHolidays\RenewSchoolHolidays;
use Symfony\Component\Clock\ClockInterface;

/** When the National Education does not answer, the task fails and runs again the next day. */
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
