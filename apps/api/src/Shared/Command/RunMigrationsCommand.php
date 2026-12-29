<?php

declare(strict_types=1);

namespace App\Shared\Command;

use App\Shared\Migration\Migration;
use App\Shared\Migration\Migrations;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Each deployment of an instance runs it in the instance's migrations function, after Terraform. A failing migration
 * stops the next ones, which may depend on it, and fails the deployment.
 */
#[AsCommand(name: 'app:migrations:run', description: 'Run the data migrations the instance has not run yet, in the order of their versions')]
final readonly class RunMigrationsCommand
{
    public function __construct(private Migrations $migrations)
    {
    }

    public function __invoke(SymfonyStyle $io): int
    {
        $pending = $this->migrations->pending();
        if ([] === $pending) {
            $io->success('No migration was pending.');
        }

        foreach ($pending as $migration) {
            try {
                $this->migrations->run($migration);
            } catch (\Throwable $failure) {
                $io->error(sprintf('%s failed: %s', self::named($migration), $failure->getMessage()));

                return Command::FAILURE;
            }
            $io->writeln(sprintf('%s: %s', self::named($migration), $migration->description()));
        }

        return Command::SUCCESS;
    }

    private static function named(Migration $migration): string
    {
        return sprintf('%s %s', $migration->version(), $migration->context());
    }
}
