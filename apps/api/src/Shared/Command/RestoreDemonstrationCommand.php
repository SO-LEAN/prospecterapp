<?php

declare(strict_types=1);

namespace App\Shared\Command;

use App\Demo\DemoData;
use App\Demo\DemoFigures;
use App\Demo\DemoMembers;
use App\Shared\Persistence\Tables;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * The count's first attempt waits for no recording: Reporting's table was emptied, so the worker records nothing
 * until the count starts its version. A conflict shows that the worker records in the version being built, so a retry
 * waits for it (ADR 0209).
 */
#[AsCommand(name: 'app:demo:restore', description: 'Give the tables and the user pool the demonstration back, without recreating them')]
final readonly class RestoreDemonstrationCommand
{
    public function __construct(private Tables $tables, private DemoData $demoData, private DemoMembers $demoMembers, private DemoFigures $demoFigures)
    {
    }

    public function __invoke(SymfonyStyle $io): int
    {
        $this->tables->empty();
        $this->demoData->load();
        $this->demoData->addAContactToAttach();
        $this->demoMembers->restore();
        $this->demoFigures->count($io);

        $io->success(sprintf('Gave the tables %s and the user pool the demonstration back.', implode(', ', $this->tables->names())));

        return Command::SUCCESS;
    }
}
