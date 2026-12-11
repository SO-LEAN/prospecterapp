<?php

declare(strict_types=1);

namespace Tests\Core\Domain;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Prospecter\Core\Accounts\Domain\Model\HolidayCalendar;

final class HolidayCalendarTest extends TestCase
{
    #[DataProvider('inAlsaceMoselle')]
    public function testMoselleBasRhinAndHautRhinKeepTheirOwnHolidays(string $postalCode): void
    {
        $this->assertSame(HolidayCalendar::AlsaceMoselle, HolidayCalendar::ofPostalCode($postalCode));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function inAlsaceMoselle(): iterable
    {
        yield 'Moselle' => ['57000'];
        yield 'Bas-Rhin' => ['67000'];
        yield 'Haut-Rhin' => ['68100'];
    }

    #[DataProvider('elsewhere')]
    public function testElsewhereTheNationalHolidaysApply(?string $postalCode): void
    {
        $this->assertSame(HolidayCalendar::National, HolidayCalendar::ofPostalCode($postalCode));
    }

    /**
     * @return iterable<string, array{?string}>
     */
    public static function elsewhere(): iterable
    {
        yield 'Paris' => ['75001'];
        yield 'Meuse, next to Moselle' => ['55000'];
        yield 'Vosges, next to Haut-Rhin' => ['88000'];
        yield 'a postal code ending as Moselle starts' => ['10570'];
        yield 'no postal code' => [null];
    }
}
