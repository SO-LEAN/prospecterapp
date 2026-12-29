<?php

declare(strict_types=1);

namespace Tests\App\Double;

use App\Shared\Migration\Migration;

/**
 * A migration that only counts its runs, or fails when told to.
 */
final class MigrationOfTheTests implements Migration
{
    public int $runs = 0;

    public function __construct(
        private readonly string $version,
        private readonly string $context = 'campaigns',
        private readonly string $description = 'Rename the predefined tags',
        public bool $fails = false,
    ) {
    }

    public function version(): string
    {
        return $this->version;
    }

    public function context(): string
    {
        return $this->context;
    }

    public function description(): string
    {
        return $this->description;
    }

    public function migrate(): void
    {
        ++$this->runs;

        if ($this->fails) {
            throw new \RuntimeException(sprintf('The migration %s failed', $this->version));
        }
    }
}
