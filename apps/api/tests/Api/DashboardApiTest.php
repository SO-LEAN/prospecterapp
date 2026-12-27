<?php

declare(strict_types=1);

namespace Tests\App\Api;

use PHPUnit\Framework\Attributes\Group;
use Prospecter\Core\Reporting\Application\RebuildFigures\RebuildFigures;
use Prospecter\Core\Reporting\Application\RebuildFigures\RebuildFiguresHandler;
use Symfony\Component\Clock\MockClock;
use Tests\App\Base\ApiTestCase;
use Tests\App\Base\ReadsResources;
use Tests\App\Double\OutsideServices;

#[Group('api')]
class DashboardApiTest extends ApiTestCase
{
    use ReadsResources;

    private const array FIGURES = ['activeOrganizations', 'locatedOrganizations', 'unlocatedOrganizations', 'leadingRegions', 'otherLocatedOrganizations', 'contacts', 'exchanges', 'exchangesThisMonth', 'exchangesByMonth', 'opportunities'];
    private const array NO_FIGURES = ['activeOrganizations' => 0, 'locatedOrganizations' => 0, 'unlocatedOrganizations' => 0, 'leadingRegions' => [], 'otherLocatedOrganizations' => 0, 'contacts' => 0, 'exchanges' => 0, 'exchangesThisMonth' => 0, 'exchangesByMonth' => self::NO_EXCHANGES_BY_MONTH, 'opportunities' => self::NO_OPPORTUNITIES];
    private const array NO_OPPORTUNITIES = [
        'won' => 0,
        'lost' => 0,
        'conversionRate' => null,
        'stages' => [
            ['stage' => 'discovery', 'passages' => 0, 'averageDays' => null],
            ['stage' => 'qualification', 'passages' => 0, 'averageDays' => null],
            ['stage' => 'proposal', 'passages' => 0, 'averageDays' => null],
            ['stage' => 'clientInterviews', 'passages' => 0, 'averageDays' => null],
            ['stage' => 'negotiation', 'passages' => 0, 'averageDays' => null],
        ],
        'lossReasons' => [],
    ];
    private const array NO_EXCHANGES_BY_MONTH = [
        ['month' => '2026-05', 'exchanges' => 0],
        ['month' => '2026-06', 'exchanges' => 0],
        ['month' => '2026-07', 'exchanges' => 0],
        ['month' => '2026-08', 'exchanges' => 0],
        ['month' => '2026-09', 'exchanges' => 0],
        ['month' => '2026-10', 'exchanges' => 0],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->client->disableReboot();
        $this->login();
    }

    public function testTheFiguresAreThoseReportingKeepsNotTheOrganizationsTheMapReceives(): void
    {
        $dashboard = $this->requestJson('GET', '/api/dashboard');

        $this->assertNotEmpty($dashboard['markers']);
        $this->assertSame(self::NO_FIGURES, $dashboard['stats'], 'nothing counted before the first rebuild of the figures');
    }

    public function testTheMarkerOfAFoundOrganizationOffersNoCommand(): void
    {
        $this->assertArrayNotHasKey('_links', self::recordAt($this->requestJson('GET', '/api/dashboard'), 'markers', 0));
    }

    public function testMyDashboardNamesMyOrganizationAndPlacesTheLocatedOnesOnTheMap(): void
    {
        $this->requestJson('POST', '/api/organizations', ['legalIdentity' => ['corporateName' => 'Nowhere Ltd']]);

        $dashboard = $this->requestJson('GET', '/api/dashboard');

        $this->assertResponseIsSuccessful();
        $this->assertSame('SOLEAN IT', $dashboard['organizationName']);
        $this->assertSame(['Babbage & Co SAS'], array_column(self::recordsAt($dashboard, 'markers'), 'name'), 'only the located organizations are placed on the map');
    }

    public function testTheOrganizationsStartedAreCounted(): void
    {
        self::service(RebuildFiguresHandler::class)(new RebuildFigures());
        $before = self::recordAt($this->requestJson('GET', '/api/dashboard'), 'stats');

        $this->startProspectingAnOrganizationTheGeocoderPlaces();
        $this->requestJson('POST', '/api/organizations', ['legalIdentity' => ['corporateName' => 'Nowhere Ltd']]);
        $after = self::recordAt($this->requestJson('GET', '/api/dashboard'), 'stats');

        $this->assertSame(self::FIGURES, array_keys($after));
        $this->assertSame(self::intAt($before, 'activeOrganizations') + 2, $after['activeOrganizations']);
        $this->assertSame(self::intAt($before, 'locatedOrganizations') + 1, $after['locatedOrganizations']);
    }

    public function testTheLocatedOrganizationsAreCountedByRegion(): void
    {
        self::service(RebuildFiguresHandler::class)(new RebuildFigures());
        $this->requestJson('POST', '/api/organizations', ['legalIdentity' => ['corporateName' => 'Nowhere Ltd']]);

        $stats = self::recordAt($this->requestJson('GET', '/api/dashboard'), 'stats');

        $this->assertSame([['code' => '44', 'name' => 'Grand Est', 'organizations' => 1]], $stats['leadingRegions'], 'Babbage & Co is in Colmar');
        $this->assertSame([0, 1], [$stats['otherLocatedOrganizations'], $stats['unlocatedOrganizations']]);
    }

    public function testTheExchangesAreCountedByMonthOverTheLastSixMonths(): void
    {
        self::service(RebuildFiguresHandler::class)(new RebuildFigures());

        $stats = self::recordAt($this->requestJson('GET', '/api/dashboard'), 'stats');

        $this->assertSame([
            ['month' => '2026-05', 'exchanges' => 0],
            ['month' => '2026-06', 'exchanges' => 0],
            ['month' => '2026-07', 'exchanges' => 0],
            ['month' => '2026-08', 'exchanges' => 0],
            ['month' => '2026-09', 'exchanges' => 0],
            ['month' => '2026-10', 'exchanges' => 2],
        ], $stats['exchangesByMonth'], 'the demonstration notes two exchanges in October 2026');
    }

    public function testTheOpportunitiesTellTheConversionRateEachStagesAverageTimeAndTheLossReasons(): void
    {
        self::service(RebuildFiguresHandler::class)(new RebuildFigures());
        $safran = self::stringAt($this->requestJson('POST', '/api/organizations', ['legalIdentity' => ['corporateName' => 'Safran SA']]), 'id');
        $lost = self::stringAt($this->requestJson('POST', '/api/opportunities', ['name' => 'Audit SI 2027', 'organizationId' => $safran]), 'id');
        $this->requestJson('POST', '/api/opportunities', ['name' => 'TMA 2027', 'organizationId' => $safran]);
        $this->theClockMoves('+36 hours');

        $this->requestJson('POST', '/api/opportunities/'.$lost.'/lost', ['reason' => 'price']);

        $this->assertSame([
            'won' => 0,
            'lost' => 1,
            'conversionRate' => 0,
            'stages' => [
                ['stage' => 'discovery', 'passages' => 1, 'averageDays' => 1.5],
                ['stage' => 'qualification', 'passages' => 0, 'averageDays' => null],
                ['stage' => 'proposal', 'passages' => 0, 'averageDays' => null],
                ['stage' => 'clientInterviews', 'passages' => 0, 'averageDays' => null],
                ['stage' => 'negotiation', 'passages' => 0, 'averageDays' => null],
            ],
            'lossReasons' => [['reason' => 'price', 'opportunities' => 1]],
        ], self::valueAt($this->requestJson('GET', '/api/dashboard'), 'stats', 'opportunities'));
    }

    public function testARebuildCountsTheOpportunitiesAgainFromSales(): void
    {
        $safran = self::stringAt($this->requestJson('POST', '/api/organizations', ['legalIdentity' => ['corporateName' => 'Safran SA']]), 'id');
        $won = self::stringAt($this->requestJson('POST', '/api/opportunities', ['name' => 'Audit SI 2027', 'organizationId' => $safran]), 'id');
        $this->theClockMoves('+2 days');
        $this->requestJson('POST', '/api/opportunities/'.$won.'/won');

        self::service(RebuildFiguresHandler::class)(new RebuildFigures());

        $this->assertSame([
            'won' => 1,
            'lost' => 0,
            'conversionRate' => 100,
            'stages' => [
                ['stage' => 'discovery', 'passages' => 1, 'averageDays' => 2],
                ['stage' => 'qualification', 'passages' => 0, 'averageDays' => null],
                ['stage' => 'proposal', 'passages' => 0, 'averageDays' => null],
                ['stage' => 'clientInterviews', 'passages' => 0, 'averageDays' => null],
                ['stage' => 'negotiation', 'passages' => 0, 'averageDays' => null],
            ],
            'lossReasons' => [],
        ], self::recordAt($this->requestJson('GET', '/api/dashboard'), 'stats', 'opportunities'));
    }

    private function theClockMoves(string $by): void
    {
        $clock = $this->client->getContainer()->get('clock');
        self::assertInstanceOf(MockClock::class, $clock);
        $clock->modify($by);
    }

    private function startProspectingAnOrganizationTheGeocoderPlaces(): void
    {
        self::service(OutsideServices::class)->geocoderPlaces(7.7456, 48.5834);
        $this->requestJson('POST', '/api/organizations', ['legalIdentity' => ['corporateName' => 'Somewhere SAS'], 'address' => ['city' => 'Strasbourg']]);
        self::service(OutsideServices::class)->reset();
    }
}
