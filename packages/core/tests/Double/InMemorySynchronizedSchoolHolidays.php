<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\Accounts\Application\Port\SynchronizedSchoolHolidays;
use Prospecter\Core\Accounts\Domain\Model\SchoolHoliday;

/**
 * Keeps the school holidays of the last synchronization, as the adapter keeps them in one item.
 */
final class InMemorySynchronizedSchoolHolidays implements SynchronizedSchoolHolidays
{
    /** @var list<SchoolHoliday> */
    private array $holidays = [];
    private ?\DateTimeImmutable $synchronizedAt = null;

    public function replaceWith(array $holidays, \DateTimeImmutable $at): void
    {
        $this->holidays = $holidays;
        $this->synchronizedAt = $at;
    }

    /**
     * @return list<SchoolHoliday>
     */
    public function all(): array
    {
        return $this->holidays;
    }

    public function lastSynchronizedAt(): ?\DateTimeImmutable
    {
        return $this->synchronizedAt;
    }
}
