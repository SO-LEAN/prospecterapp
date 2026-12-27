<?php

declare(strict_types=1);

namespace App\Reporting\Command;

use App\Reporting\AntiCorruption\AccountsSourceAccounts;
use App\Reporting\RebuildOfTheFigures;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:reporting:rebuild', description: 'Count every account\'s figures again from the other contexts\' state')]
final readonly class RebuildFiguresCommand
{
    public function __construct(private RebuildOfTheFigures $rebuild, private AccountsSourceAccounts $sourceAccounts)
    {
    }

    public function __invoke(SymfonyStyle $io): int
    {
        $io->comment('Waiting five minutes for the facts being recorded, then counting every account again...');
        $this->rebuild->run($io);
        $io->success(sprintf('The figures are counted again for %d account(s).', iterator_count($this->sourceAccounts->all())));

        return Command::SUCCESS;
    }
}
