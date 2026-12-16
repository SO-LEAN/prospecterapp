<?php

declare(strict_types=1);

namespace Tests\App\Accounts;

use Prospecter\Core\Accounts\Application\Port\SynchronizedSchoolHolidays;
use Prospecter\Core\Accounts\Domain\Model\SchoolBreak;
use Prospecter\Core\Accounts\Domain\Model\SchoolHoliday;
use Prospecter\Core\Accounts\Domain\Model\SchoolZone;
use Tests\App\Base\ApiTestCase;

/**
 * The school holidays of the last synchronization, in one item of the Accounts table.
 */
class DynamoSynchronizedSchoolHolidaysTest extends ApiTestCase
{
    public function testTheSynchronizedHolidaysAreReadAsTheyWereWritten(): void
    {
        $holidays = [
            new SchoolHoliday(SchoolBreak::Winter, SchoolZone::B, '2027-02-20', '2027-03-08'),
            new SchoolHoliday(SchoolBreak::AscensionBridge, SchoolZone::A, '2027-05-06', '2027-05-10'),
        ];
        $this->synchronizedSchoolHolidays()->replaceWith($holidays, new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS));

        $this->assertEquals($holidays, $this->synchronizedSchoolHolidays()->all());
    }

    public function testNoHolidaysBeforeTheFirstSynchronization(): void
    {
        self::forgetTheSynchronization();

        $this->assertSame([], $this->synchronizedSchoolHolidays()->all());
    }

    public function testNoMomentBeforeTheFirstSynchronization(): void
    {
        self::forgetTheSynchronization();

        $this->assertNull($this->synchronizedSchoolHolidays()->lastSynchronizedAt());
    }

    private static function forgetTheSynchronization(): void
    {
        $table = self::tableOf('accounts');
        $table->transact([$table->deleting('SCHOOL_HOLIDAYS', 'SCHOOL_HOLIDAYS')]);
    }

    public function testASynchronizationReplacesTheHolidaysOfThePreviousOne(): void
    {
        $winter = new SchoolHoliday(SchoolBreak::Winter, SchoolZone::B, '2027-02-20', '2027-03-08');
        $this->synchronizedSchoolHolidays()->replaceWith([new SchoolHoliday(SchoolBreak::Spring, SchoolZone::C, '2027-04-03', '2027-04-19')], new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS));
        $this->synchronizedSchoolHolidays()->replaceWith([$winter], new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS));

        $this->assertEquals([$winter], $this->synchronizedSchoolHolidays()->all());
    }

    public function testKeepsTheMomentOfTheLastSynchronization(): void
    {
        $this->synchronizedSchoolHolidays()->replaceWith([], new \DateTimeImmutable('2027-01-01T03:00:00+00:00'));

        $this->assertEquals(new \DateTimeImmutable('2027-01-01T03:00:00+00:00'), $this->synchronizedSchoolHolidays()->lastSynchronizedAt());
    }

    private function synchronizedSchoolHolidays(): SynchronizedSchoolHolidays
    {
        return self::service(SynchronizedSchoolHolidays::class);
    }
}
