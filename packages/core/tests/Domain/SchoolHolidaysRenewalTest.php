<?php

declare(strict_types=1);

namespace Tests\Core\Domain;

use PHPUnit\Framework\TestCase;
use Prospecter\Core\Accounts\Domain\Rule\SchoolHolidaysRenewal;

final class SchoolHolidaysRenewalTest extends TestCase
{
    public function testHolidaysSynchronizedLessThanSixMonthsAgoAreKept(): void
    {
        $this->assertFalse(SchoolHolidaysRenewal::isDue(new \DateTimeImmutable('2027-01-01 03:00'), at: new \DateTimeImmutable('2027-06-30 03:00')));
    }

    public function testHolidaysSynchronizedSixMonthsAgoAreRenewed(): void
    {
        $this->assertTrue(SchoolHolidaysRenewal::isDue(new \DateTimeImmutable('2027-01-01 03:00'), at: new \DateTimeImmutable('2027-07-01 03:00')));
    }

    public function testHolidaysNeverSynchronizedAreTaken(): void
    {
        $this->assertTrue(SchoolHolidaysRenewal::isDue(null, at: new \DateTimeImmutable('2027-07-01 03:00')));
    }
}
