<?php

declare(strict_types=1);

namespace App\Shared\Migration;

use App\Shared\Persistence\MigrationRegistry;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

final readonly class Migrations
{
    /**
     * @param iterable<Migration> $migrations
     */
    public function __construct(
        #[AutowireIterator(Migration::TAG)]
        private iterable $migrations,
        private MigrationRegistry $registry,
    ) {
    }

    /**
     * @return list<Migration>
     */
    public function pending(): array
    {
        $every = array_values([...$this->migrations]);
        self::refuseTwoOfOneVersion($every);
        $migrations = array_filter($every, fn (Migration $migration): bool => !$this->registry->hasRun($migration));
        usort($migrations, static fn (Migration $one, Migration $other): int => $one->version() <=> $other->version());

        return $migrations;
    }

    /**
     * @param list<Migration> $migrations
     */
    private static function refuseTwoOfOneVersion(array $migrations): void
    {
        $versions = array_map(static fn (Migration $migration): string => $migration->version(), $migrations);
        $repeated = array_keys(array_filter(array_count_values($versions), static fn (int $count): bool => $count > 1));

        if ([] !== $repeated) {
            throw new \LogicException(sprintf('Two migrations have the version %s: a version orders them, so each needs its own', $repeated[0]));
        }
    }

    /**
     * Records the migration only once it is done: a migration that fails, or stops at the function's 15 minutes, stays
     * pending.
     */
    public function run(Migration $migration): void
    {
        $migration->migrate();
        $this->registry->record($migration);
    }
}
