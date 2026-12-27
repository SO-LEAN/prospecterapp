<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Port;

use Prospecter\Core\Accounts\Domain\Model\SchoolHoliday;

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

    public function lastSynchronizedAt(): ?\DateTimeImmutable;
}
