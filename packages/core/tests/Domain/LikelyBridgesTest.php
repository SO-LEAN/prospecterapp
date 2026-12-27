<?php

declare(strict_types=1);

namespace Tests\Core\Domain;

use PHPUnit\Framework\TestCase;
use Prospecter\Core\Accounts\Domain\Model\HolidayCalendar;
use Prospecter\Core\Accounts\Domain\Model\PublicHoliday;
use Prospecter\Core\Accounts\Domain\Rule\LikelyBridges;

final class LikelyBridgesTest extends TestCase
{
    public function testTheFridayAfterAHolidayOnAThursday(): void
    {
        $this->assertSame([
            '2027-05-07' => PublicHoliday::Ascension,
            '2027-11-12' => PublicHoliday::Armistice,
        ], LikelyBridges::in(2027, HolidayCalendar::National));
    }

    public function testTheMondayBeforeAHolidayOnATuesday(): void
    {
        $this->assertSame([
            '2026-01-02' => PublicHoliday::NewYearsDay,
            '2026-05-15' => PublicHoliday::Ascension,
            '2026-07-13' => PublicHoliday::BastilleDay,
        ], LikelyBridges::in(2026, HolidayCalendar::National));
    }

    public function testTheLastMondayOfAYearBridgesTheNextNewYearsDay(): void
    {
        $this->assertSame([
            '2029-04-30' => PublicHoliday::LabourDay,
            '2029-05-07' => PublicHoliday::VictoryInEurope,
            '2029-05-11' => PublicHoliday::Ascension,
            '2029-11-02' => PublicHoliday::AllSaints,
            '2029-12-24' => PublicHoliday::Christmas,
            '2029-12-31' => PublicHoliday::NewYearsDay,
        ], LikelyBridges::in(2029, HolidayCalendar::National));
    }

    public function testANewYearsDayOnATuesdayBridgesNothingInItsOwnYear(): void
    {
        $this->assertSame([
            '2030-05-31' => PublicHoliday::Ascension,
            '2030-08-16' => PublicHoliday::Assumption,
        ], LikelyBridges::in(2030, HolidayCalendar::National));
    }

    public function testAPublicHolidayIsNoBridge(): void
    {
        $this->assertSame([
            '2025-05-02' => PublicHoliday::LabourDay,
            '2025-05-09' => PublicHoliday::VictoryInEurope,
            '2025-05-30' => PublicHoliday::Ascension,
            '2025-11-10' => PublicHoliday::Armistice,
        ], LikelyBridges::in(2025, HolidayCalendar::AlsaceMoselle));
    }
}
