<?php

declare(strict_types=1);

namespace App\Accounts\Command;

use App\Shared\CommandBus;
use Prospecter\Core\Accounts\Application\Port\SynchronizedSchoolHolidays;
use Prospecter\Core\Accounts\Application\SalesCalendar\SynchronizeSchoolHolidays\SynchronizeSchoolHolidays;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Takes the school holidays from the National Education at once, for every account (ADR 0248). Run it on the local
 * stack, whose MiniStack runs no schedule, or on an instance once the National Education publishes a new school year.
 */
#[AsCommand(name: 'app:school-holidays:synchronize', description: 'Take the school holidays from the National Education now, for every account')]
final readonly class SynchronizeSchoolHolidaysCommand
{
    public function __construct(
        private CommandBus $commands,
        private SynchronizedSchoolHolidays $synchronized,
        private ClockInterface $clock,
    ) {
    }

    public function __invoke(SymfonyStyle $io): int
    {
        $this->commands->dispatch(new SynchronizeSchoolHolidays($this->clock->now()));
        $io->success(sprintf('%d school holiday(s) synchronized.', count($this->synchronized->all())));

        return Command::SUCCESS;
    }
}
