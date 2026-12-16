<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Port;

use Prospecter\Core\Accounts\Domain\Model\SchoolHoliday;

/**
 * The school holidays last taken from the National Education. Every account reads the same ones.
 */
interface SynchronizedSchoolHolidays
{
    /**
     * @param list<SchoolHoliday> $holidays
     */
    public function replaceWith(array $holidays, \DateTimeImmutable $at): void;

    /**
     * @return list<SchoolHoliday>
     */
    public function all(): array;

    /**
     * The moment of the last synchronization, none before the first.
     */
    public function lastSynchronizedAt(): ?\DateTimeImmutable;
}
