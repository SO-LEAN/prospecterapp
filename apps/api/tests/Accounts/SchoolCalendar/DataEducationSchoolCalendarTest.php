<?php

declare(strict_types=1);

namespace Tests\App\Accounts\SchoolCalendar;

use App\Accounts\SchoolCalendar\DataEducationSchoolCalendar;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Prospecter\Core\Accounts\Application\Port\SchoolCalendarUnavailable;
use Prospecter\Core\Accounts\Domain\Model\SchoolBreak;
use Prospecter\Core\Accounts\Domain\Model\SchoolHoliday;
use Prospecter\Core\Accounts\Domain\Model\SchoolZone;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\JsonMockResponse;
use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * The school holidays read from data.education.gouv.fr, answered by a double: no test calls the real service.
 */
class DataEducationSchoolCalendarTest extends TestCase
{
    private const string URL = 'https://school-calendar.test/exports/json';

    public function testReadsEachZonesHolidaysOnTheDaysOfMainlandFrance(): void
    {
        $client = new MockHttpClient(new JsonMockResponse([
            self::record('Vacances d\'Hiver', 'Zone B', '2027-02-19T23:00:00+00:00', '2027-03-07T23:00:00+00:00'),
        ]));

        $this->assertEquals(
            [new SchoolHoliday(SchoolBreak::Winter, SchoolZone::B, '2027-02-20', '2027-03-08')],
            new DataEducationSchoolCalendar($client, self::URL)->holidays(),
        );
    }

    #[DataProvider('eachHolidays')]
    public function testReadsEachHolidaysByTheirDescription(string $description, SchoolBreak $break): void
    {
        $client = new MockHttpClient(new JsonMockResponse([self::record($description, 'Zone A', '2026-10-16T22:00:00+00:00', '2026-11-01T23:00:00+00:00', 'Élèves')]));

        $this->assertEquals([new SchoolHoliday($break, SchoolZone::A, '2026-10-17', '2026-11-02')], new DataEducationSchoolCalendar($client, self::URL)->holidays());
    }

    /**
     * @return iterable<string, array{string, SchoolBreak}>
     */
    public static function eachHolidays(): iterable
    {
        yield 'All Saints' => ['Vacances de la Toussaint', SchoolBreak::AllSaints];
        yield 'Christmas' => ['Vacances de Noël', SchoolBreak::Christmas];
        yield 'winter' => ['Vacances d\'Hiver', SchoolBreak::Winter];
        yield 'spring' => ['Vacances de Printemps', SchoolBreak::Spring];
        yield 'the Ascension bridge' => ['Pont de l\'Ascension', SchoolBreak::AscensionBridge];
        yield 'summer' => ['Vacances d\'Été', SchoolBreak::Summer];
    }

    #[DataProvider('eachZone')]
    public function testReadsEachZoneByItsName(string $name, SchoolZone $zone): void
    {
        $client = new MockHttpClient(new JsonMockResponse([self::record('Vacances d\'Hiver', $name, '2027-02-05T23:00:00+00:00', '2027-02-21T23:00:00+00:00')]));

        $this->assertEquals([new SchoolHoliday(SchoolBreak::Winter, $zone, '2027-02-06', '2027-02-22')], new DataEducationSchoolCalendar($client, self::URL)->holidays());
    }

    /**
     * @return iterable<string, array{string, SchoolZone}>
     */
    public static function eachZone(): iterable
    {
        yield 'A' => ['Zone A', SchoolZone::A];
        yield 'B' => ['Zone B', SchoolZone::B];
        yield 'C' => ['Zone C', SchoolZone::C];
    }

    public function testLeavesOutWhatIsNoHolidays(): void
    {
        $client = new MockHttpClient(new JsonMockResponse([
            self::record('Début des Vacances d\'Été', 'Zone B', '2028-07-03T22:00:00+00:00', '2028-07-03T22:00:00+00:00'),
            self::record('Vacances d\'Hiver', 'Zone B', '2027-02-19T23:00:00+00:00', '2027-03-07T23:00:00+00:00'),
        ]));

        $this->assertEquals([new SchoolHoliday(SchoolBreak::Winter, SchoolZone::B, '2027-02-20', '2027-03-08')], new DataEducationSchoolCalendar($client, self::URL)->holidays());
    }

    public function testAServiceThatDoesNotAnswerGivesNoHolidays(): void
    {
        $this->expectExceptionObject(SchoolCalendarUnavailable::because('The National Education\'s school calendar did not answer'));

        new DataEducationSchoolCalendar(new MockHttpClient(new MockResponse('', ['http_code' => 503])), self::URL)->holidays();
    }

    public function testAnAnswerOtherThanRecordsGivesNoHolidays(): void
    {
        $this->expectExceptionObject(SchoolCalendarUnavailable::because('The National Education\'s school calendar did not answer'));

        new DataEducationSchoolCalendar(new MockHttpClient(new JsonMockResponse(['error_code' => 'ODSQLError'])), self::URL)->holidays();
    }

    public function testAsksOnceForEachZonesPupilsHolidays(): void
    {
        $client = new MockHttpClient(function (string $method, string $url): JsonMockResponse {
            $this->assertSame('GET', $method);
            $this->assertSame(self::URL.'?select=description%2Cpopulation%2Czones%2Cstart_date%2Cend_date'
                .'&group_by=description%2Cpopulation%2Czones%2Cstart_date%2Cend_date'
                .'&where=zones%20in%20(%22Zone%20A%22%2C%22Zone%20B%22%2C%22Zone%20C%22)%20and%20population%20!%3D%20%22Enseignants%22', $url);

            return new JsonMockResponse([]);
        });

        $this->assertSame([], new DataEducationSchoolCalendar($client, self::URL)->holidays());
    }

    /**
     * @return array<string, string>
     */
    private static function record(string $description, string $zone, string $start, string $end, string $population = '-'): array
    {
        return ['description' => $description, 'population' => $population, 'zones' => $zone, 'start_date' => $start, 'end_date' => $end];
    }
}
