<?php

declare(strict_types=1);

namespace Tests\App\Api;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Prospecter\Core\Accounts\Application\Port\SynchronizedSchoolHolidays;
use Prospecter\Core\Accounts\Domain\Model\SchoolBreak;
use Prospecter\Core\Accounts\Domain\Model\SchoolHoliday;
use Prospecter\Core\Accounts\Domain\Model\SchoolZone;
use Tests\App\Base\ApiTestCase;
use Tests\App\Base\ReadsResources;

/**
 * My account's sales calendar: the public holidays and the likely bridges of its region, and every zone's school
 * holidays. The demonstration's account is in Strasbourg, in Alsace-Moselle.
 */
#[Group('api')]
class SalesCalendarApiTest extends ApiTestCase
{
    use ReadsResources;

    public function testAMonthGivesItsPublicHolidaysInTheAccountsRegionAndTheDemonstrationsSchoolHolidays(): void
    {
        $this->login();

        $calendar = $this->requestJson('GET', '/api/me/sales-calendar?year=2026&month=4');

        $this->assertResponseIsSuccessful();
        $this->assertSame([
            'holidayCalendar' => 'alsaceMoselle',
            'publicHolidays' => [
                ['day' => '2026-04-03', 'holiday' => 'goodFriday', 'regional' => true],
                ['day' => '2026-04-06', 'holiday' => 'easterMonday', 'regional' => false],
            ],
            'likelyBridges' => [],
            'schoolHolidays' => [
                ['holidays' => 'spring', 'zone' => 'A', 'from' => '2026-04-04', 'until' => '2026-04-20'],
                ['holidays' => 'spring', 'zone' => 'B', 'from' => '2026-04-11', 'until' => '2026-04-27'],
                ['holidays' => 'spring', 'zone' => 'C', 'from' => '2026-04-18', 'until' => '2026-05-04'],
            ],
            '_links' => ['self' => ['href' => '/api/me/sales-calendar?year=2026&month=4', 'method' => 'GET']],
        ], $calendar);
    }

    public function testAYearGivesItsLikelyBridges(): void
    {
        $this->login();

        $calendar = $this->requestJson('GET', '/api/me/sales-calendar?year=2026');

        $this->assertResponseIsSuccessful();
        $this->assertSame([
            ['day' => '2026-01-02', 'holiday' => 'newYearsDay'],
            ['day' => '2026-05-15', 'holiday' => 'ascension'],
            ['day' => '2026-07-13', 'holiday' => 'bastilleDay'],
        ], $calendar['likelyBridges']);
        $this->assertCount(13, self::arrayAt($calendar, 'publicHolidays'));
        $this->assertSame(['href' => '/api/me/sales-calendar?year=2026', 'method' => 'GET'], self::valueAt($calendar, '_links', 'self'));
    }

    public function testAMonthGivesEveryZonesSchoolHolidaysItOverlaps(): void
    {
        self::service(SynchronizedSchoolHolidays::class)->replaceWith([
            new SchoolHoliday(SchoolBreak::Christmas, SchoolZone::A, '2026-12-19', '2027-01-04'),
            new SchoolHoliday(SchoolBreak::Winter, SchoolZone::B, '2027-02-20', '2027-03-08'),
            new SchoolHoliday(SchoolBreak::Winter, SchoolZone::C, '2027-02-06', '2027-02-22'),
        ], new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS));
        $this->login();

        $calendar = $this->requestJson('GET', '/api/me/sales-calendar?year=2027&month=2');

        $this->assertResponseIsSuccessful();
        $this->assertSame([
            ['holidays' => 'winter', 'zone' => 'B', 'from' => '2027-02-20', 'until' => '2027-03-08'],
            ['holidays' => 'winter', 'zone' => 'C', 'from' => '2027-02-06', 'until' => '2027-02-22'],
        ], $calendar['schoolHolidays']);
    }

    #[DataProvider('invalidPeriods')]
    public function testAnInvalidPeriodIsUnprocessable(string $query, string $field): void
    {
        $this->login();

        $problem = $this->requestJson('GET', '/api/me/sales-calendar?'.$query);

        $this->assertResponseStatusCodeSame(422);
        $this->assertSame([$field], $this->violatedFields($problem));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function invalidPeriods(): iterable
    {
        yield 'no year' => ['month=4', 'year'];
        yield 'a year before 2000' => ['year=1999', 'year'];
        yield 'a year after 2100' => ['year=2101', 'year'];
        yield 'month 0' => ['year=2026&month=0', 'month'];
        yield 'month 13' => ['year=2026&month=13', 'month'];
    }
}
