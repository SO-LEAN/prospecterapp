<?php

declare(strict_types=1);

namespace Tests\Core\Domain;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Prospecter\Core\Accounts\Domain\Model\SalesPeriod;

final class SalesPeriodTest extends TestCase
{
    #[DataProvider('daysOfApril')]
    public function testAMonthHoldsItsOwnDays(string $day): void
    {
        $this->assertTrue(new SalesPeriod(2026, 4)->holds($day));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function daysOfApril(): iterable
    {
        yield 'its first day' => ['2026-04-01'];
        yield 'its last day' => ['2026-04-30'];
    }

    #[DataProvider('daysAroundApril')]
    public function testAMonthLeavesOutTheOtherMonthsDays(string $day): void
    {
        $this->assertFalse(new SalesPeriod(2026, 4)->holds($day));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function daysAroundApril(): iterable
    {
        yield 'the day before' => ['2026-03-31'];
        yield 'the day after' => ['2026-05-01'];
        yield 'the same month a year later' => ['2027-04-01'];
    }

    #[DataProvider('daysOf2026')]
    public function testAYearHoldsEveryMonthsDays(string $day): void
    {
        $this->assertTrue(new SalesPeriod(2026)->holds($day));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function daysOf2026(): iterable
    {
        yield 'its first day' => ['2026-01-01'];
        yield 'its last day' => ['2026-12-31'];
    }

    #[DataProvider('daysAround2026')]
    public function testAYearLeavesOutTheOtherYearsDays(string $day): void
    {
        $this->assertFalse(new SalesPeriod(2026)->holds($day));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function daysAround2026(): iterable
    {
        yield 'the day before' => ['2025-12-31'];
        yield 'the day after' => ['2027-01-01'];
    }

    #[DataProvider('holidaysDuringFebruary')]
    public function testAMonthOverlapsHolidaysThatShareOneOfItsDays(string $from, string $until): void
    {
        $this->assertTrue(new SalesPeriod(2027, 2)->overlaps($from, $until));
    }

    /**
     * @return iterable<string, array{string, string}> holidays from their first day until the day school starts again
     */
    public static function holidaysDuringFebruary(): iterable
    {
        yield 'starting on its last day' => ['2027-02-28', '2027-03-08'];
        yield 'school starting again on its second day' => ['2027-01-23', '2027-02-02'];
        yield 'spanning the whole month' => ['2027-01-30', '2027-03-08'];
    }

    #[DataProvider('holidaysAroundFebruary')]
    public function testAMonthDoesNotOverlapHolidaysOutsideItsDays(string $from, string $until): void
    {
        $this->assertFalse(new SalesPeriod(2027, 2)->overlaps($from, $until));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function holidaysAroundFebruary(): iterable
    {
        yield 'school starting again on its first day' => ['2027-01-23', '2027-02-01'];
        yield 'starting the day after its last day' => ['2027-03-01', '2027-03-08'];
    }

    #[DataProvider('holidaysAround2027')]
    public function testAYearOverlapsHolidaysThatShareOneOfItsDays(string $from, string $until, bool $overlaps): void
    {
        $this->assertSame($overlaps, new SalesPeriod(2027)->overlaps($from, $until));
    }

    /**
     * @return iterable<string, array{string, string, bool}>
     */
    public static function holidaysAround2027(): iterable
    {
        yield 'Christmas from the year before' => ['2026-12-19', '2027-01-04', true];
        yield 'Christmas into the year after' => ['2027-12-18', '2028-01-03', true];
        yield 'school starting again on its first day' => ['2026-12-19', '2027-01-01', false];
        yield 'starting the day after its last day' => ['2028-01-01', '2028-01-08', false];
    }
}
