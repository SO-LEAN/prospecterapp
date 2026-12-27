<?php

declare(strict_types=1);

namespace Tests\Core\Domain;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Prospecter\Core\Accounts\Domain\Model\HolidayCalendar;
use Prospecter\Core\Accounts\Domain\Model\PublicHoliday;
use Prospecter\Core\Accounts\Domain\Rule\PublicHolidays;

final class PublicHolidaysTest extends TestCase
{
    public function testFranceHasElevenPublicHolidaysByDay(): void
    {
        $this->assertSame([
            '2026-01-01' => PublicHoliday::NewYearsDay,
            '2026-04-06' => PublicHoliday::EasterMonday,
            '2026-05-01' => PublicHoliday::LabourDay,
            '2026-05-08' => PublicHoliday::VictoryInEurope,
            '2026-05-14' => PublicHoliday::Ascension,
            '2026-05-25' => PublicHoliday::WhitMonday,
            '2026-07-14' => PublicHoliday::BastilleDay,
            '2026-08-15' => PublicHoliday::Assumption,
            '2026-11-01' => PublicHoliday::AllSaints,
            '2026-11-11' => PublicHoliday::Armistice,
            '2026-12-25' => PublicHoliday::Christmas,
        ], PublicHolidays::in(2026, HolidayCalendar::National));
    }

    public function testAlsaceMoselleAddsGoodFridayAndSaintStephensDay(): void
    {
        $this->assertSame([
            '2026-01-01' => PublicHoliday::NewYearsDay,
            '2026-04-03' => PublicHoliday::GoodFriday,
            '2026-04-06' => PublicHoliday::EasterMonday,
            '2026-05-01' => PublicHoliday::LabourDay,
            '2026-05-08' => PublicHoliday::VictoryInEurope,
            '2026-05-14' => PublicHoliday::Ascension,
            '2026-05-25' => PublicHoliday::WhitMonday,
            '2026-07-14' => PublicHoliday::BastilleDay,
            '2026-08-15' => PublicHoliday::Assumption,
            '2026-11-01' => PublicHoliday::AllSaints,
            '2026-11-11' => PublicHoliday::Armistice,
            '2026-12-25' => PublicHoliday::Christmas,
            '2026-12-26' => PublicHoliday::SaintStephensDay,
        ], PublicHolidays::in(2026, HolidayCalendar::AlsaceMoselle));
    }

    public function testOnlyAlsaceMosellesOwnHolidaysAreRegional(): void
    {
        $this->assertSame([PublicHoliday::GoodFriday, PublicHoliday::SaintStephensDay], array_values(array_filter(PublicHoliday::cases(), static fn (PublicHoliday $holiday): bool => $holiday->isRegional())));
    }

    #[DataProvider('easterMondays')]
    public function testTheMovableFeastsFollowEaster(int $year, string $easterMonday): void
    {
        $monday = new \DateTimeImmutable($easterMonday);

        $this->assertSame([
            $easterMonday => PublicHoliday::EasterMonday,
            $monday->modify('+38 days')->format('Y-m-d') => PublicHoliday::Ascension,
            $monday->modify('+49 days')->format('Y-m-d') => PublicHoliday::WhitMonday,
        ], array_filter(PublicHolidays::in($year, HolidayCalendar::National), static fn (PublicHoliday $holiday): bool => in_array($holiday, [PublicHoliday::EasterMonday, PublicHoliday::Ascension, PublicHoliday::WhitMonday], true)));
    }

    /**
     * @return iterable<string, array{int, string}>
     */
    public static function easterMondays(): iterable
    {
        yield '2020' => [2020, '2020-04-13'];
        yield '2021' => [2021, '2021-04-05'];
        yield '2022' => [2022, '2022-04-18'];
        yield '2023' => [2023, '2023-04-10'];
        yield '2024, Easter in March' => [2024, '2024-04-01'];
        yield '2025' => [2025, '2025-04-21'];
        yield '2026' => [2026, '2026-04-06'];
        yield '2027' => [2027, '2027-03-29'];
        yield '2028' => [2028, '2028-04-17'];
        yield '2029' => [2029, '2029-04-02'];
        yield '2030' => [2030, '2030-04-22'];
        yield '2031' => [2031, '2031-04-14'];
        yield '2032' => [2032, '2032-03-29'];
        yield '2033' => [2033, '2033-04-18'];
        yield '2034' => [2034, '2034-04-10'];
        yield '2035' => [2035, '2035-03-26'];
        yield '2036' => [2036, '2036-04-14'];
        yield '2037' => [2037, '2037-04-06'];
        yield '2038, the latest' => [2038, '2038-04-26'];
        yield '2039' => [2039, '2039-04-11'];
        yield '2040' => [2040, '2040-04-02'];
        yield '2049, Easter moved back a week' => [2049, '2049-04-19'];
        yield '2076, Easter moved back a week' => [2076, '2076-04-20'];
        yield '2100, the last year a calendar reads' => [2100, '2100-03-29'];
        yield '1818, Easter at its earliest' => [1818, '1818-03-23'];
        yield '1943, Easter at its latest' => [1943, '1943-04-26'];
        yield '2285, Easter at its earliest' => [2285, '2285-03-23'];
    }
}
