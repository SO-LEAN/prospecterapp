<?php

declare(strict_types=1);

namespace App\Accounts\Persistence;

use App\Shared\Persistence\Documents;
use App\Shared\Persistence\Table;
use App\Shared\Typed;
use Prospecter\Core\Accounts\Application\Port\SynchronizedSchoolHolidays;
use Prospecter\Core\Accounts\Domain\Model\SchoolBreak;
use Prospecter\Core\Accounts\Domain\Model\SchoolHoliday;
use Prospecter\Core\Accounts\Domain\Model\SchoolZone;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * The school holidays of the last synchronization, in one item of the Accounts table: `SCHOOL_HOLIDAYS` /
 * `SCHOOL_HOLIDAYS`. Every account reads the same item.
 */
final readonly class DynamoSynchronizedSchoolHolidays implements SynchronizedSchoolHolidays
{
    public function __construct(#[Target] private Table $accountsTable)
    {
    }

    private const string SCHOOL_HOLIDAYS = 'SCHOOL_HOLIDAYS';

    public function replaceWith(array $holidays, \DateTimeImmutable $at): void
    {
        $this->accountsTable->transact([$this->accountsTable->putting([
            'PK' => self::SCHOOL_HOLIDAYS,
            'SK' => self::SCHOOL_HOLIDAYS,
            'schoolHolidays' => array_map(self::documentOf(...), $holidays),
            'synchronizedAt' => Documents::moment($at),
        ])]);
    }

    public function all(): array
    {
        $item = $this->item();

        return null === $item ? [] : array_map(self::restore(...), Typed::documents($item['schoolHolidays']));
    }

    public function lastSynchronizedAt(): ?\DateTimeImmutable
    {
        $item = $this->item();

        return null === $item ? null : Documents::momentOf(Typed::string($item['synchronizedAt']));
    }

    /**
     * @return array<string, mixed>|null
     */
    private function item(): ?array
    {
        return $this->accountsTable->item(self::SCHOOL_HOLIDAYS, self::SCHOOL_HOLIDAYS);
    }

    /**
     * @return array<string, string>
     */
    private static function documentOf(SchoolHoliday $holiday): array
    {
        return ['break' => $holiday->break->value, 'zone' => $holiday->zone->value, 'from' => $holiday->from, 'until' => $holiday->until];
    }

    /**
     * @param array<string, mixed> $document
     */
    private static function restore(array $document): SchoolHoliday
    {
        return new SchoolHoliday(SchoolBreak::from(Typed::string($document['break'])), SchoolZone::from(Typed::string($document['zone'])), Typed::string($document['from']), Typed::string($document['until']));
    }
}
