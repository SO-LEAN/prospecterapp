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
}
