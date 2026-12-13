<?php

declare(strict_types=1);

namespace Tests\App\Reporting;

use App\Reporting\Persistence\DynamoFactRepository;
use App\Reporting\Persistence\ReportingKeys;
use App\Shared\Persistence\ConditionFailed;
use App\Shared\Persistence\DynamoUnitOfWork;
use App\Shared\Persistence\Table;
use Prospecter\Core\Reporting\Application\ConsultFigures\FiguresResponse;
use Prospecter\Core\Reporting\Application\ConsultFigures\MonthFigure;
use Prospecter\Core\Reporting\Application\ConsultFigures\OpportunityFigures;
use Prospecter\Core\Reporting\Application\ConsultFigures\RegionFigure;
use Prospecter\Core\Reporting\Application\FactRecorder;
use Prospecter\Core\Reporting\Application\Port\FiguresRetriever;
use Prospecter\Core\Reporting\Application\Port\ProjectionVersions;
use Prospecter\Core\Reporting\Domain\Model\ExchangeFact;
use Prospecter\Core\Reporting\Domain\Model\ExchangeId;
use Prospecter\Core\Reporting\Domain\Model\FiguresChange;
use Prospecter\Core\Reporting\Domain\Model\Month;
use Prospecter\Core\Reporting\Domain\Model\OpportunityFact;
use Prospecter\Core\Reporting\Domain\Model\OpportunityId;
use Prospecter\Core\Reporting\Domain\Model\OrganizationFact;
use Prospecter\Core\Reporting\Domain\Model\OrganizationId;
use Prospecter\Core\Reporting\Domain\Model\StagePassage;
use Prospecter\Core\Reporting\Domain\Repository\FactRepository;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Psr\Clock\ClockInterface;
use Tests\App\Base\ApiTestCase;

/**
 * The facts of a version and the figures they make, in the table of Reporting: a fact replaces the one the version
 * keeps under the condition that it is still there, its change added to the figures, so that facts recorded at the
 * same time all count.
 */
class DynamoFactRepositoryTest extends ApiTestCase
{
    private const int VERSION = 1;
    private const string SEPTEMBER = '2026-09-10T09:00:00Z';
    private const string OCTOBER = '2026-10-10T09:00:00Z';
    private const string STRASBOURG = '67482';
    private const string LYON = '69382';
    private const string AUVERGNE_RHONE_ALPES = '84';
    private const int A_DAY = 86400;

    private AccountId $account;

    protected function setUp(): void
    {
        parent::setUp();
        $this->account = new AccountId(self::newIdentity());
        $versions = self::service(ProjectionVersions::class);
        $versions->startBuilding(self::VERSION);
        $versions->activate(self::VERSION);
    }

    public function testAnOlderRevisionIsIgnored(): void
    {
        $organization = new OrganizationId(self::newIdentity());
        $this->recorder()->record($this->organization($organization, revision: 2, located: true));

        $this->recorder()->record($this->organization($organization, revision: 1, located: false));

        $this->assertEquals($this->organization($organization, revision: 2, located: true), $this->repository()->find(self::VERSION, $this->organization($organization, 0)));
        $this->assertSame([1, 1], [$this->figures()->activeOrganizations, $this->figures()->locatedOrganizations]);
    }

    public function testATerminalFactWinsAndIsForgottenFifteenDaysLater(): void
    {
        $organization = new OrganizationId(self::newIdentity());
        $this->recorder()->record($this->organization($organization, revision: 3, located: true));

        $this->recorder()->record(new OrganizationFact($this->account, $organization, 0, false, false));
        $this->recorder()->record($this->organization($organization, revision: 4, located: true));

        $item = self::storedItem($this->reportingTable(), ReportingKeys::facts(self::VERSION, $this->account->value), 'ORGANIZATION#'.$organization->value);
        $this->assertFalse($item['present']);
        $this->assertSame(new \DateTimeImmutable('2100-01-16 00:00:00 UTC')->getTimestamp(), $item['expiresAt']);
        $this->assertSame([0, 0], [$this->figures()->activeOrganizations, $this->figures()->locatedOrganizations]);
    }

    public function testTwoRecordingsOnTheSameAccountAtTheSameTimeBothCount(): void
    {
        $unitOfWork = self::service(DynamoUnitOfWork::class);
        $unitOfWork->begin();
        $this->recorder()->record($this->organization(new OrganizationId(self::newIdentity()), revision: 1));
        $this->factsOfAnotherRequest()->record(self::VERSION, $this->organization(new OrganizationId(self::newIdentity()), revision: 1), null, new FiguresChange(activeOrganizations: 1));
        $unitOfWork->commit();
        $unitOfWork->discard();

        $this->assertSame(2, $this->figures()->activeOrganizations);
    }

    public function testAFactChangedMeanwhileCancelsTheRecordingWrittenFromWhatWasRead(): void
    {
        $organization = new OrganizationId(self::newIdentity());
        $this->recorder()->record($this->organization($organization, revision: 1));
        $read = $this->repository()->find(self::VERSION, $this->organization($organization, 0));
        $this->factsOfAnotherRequest()->record(self::VERSION, $this->organization($organization, revision: 2, located: true), $read, new FiguresChange(locatedOrganizations: 1));

        try {
            $this->repository()->record(self::VERSION, $this->organization($organization, revision: 3), $read, FiguresChange::none());
            $this->fail('The recording was expected to be cancelled');
        } catch (ConditionFailed) {
            $this->assertSame(2, $this->repository()->find(self::VERSION, $this->organization($organization, 0))?->revision);
        }
    }

    public function testAnOrganizationMovedToAnotherRegionLeavesTheFormerOne(): void
    {
        $organization = new OrganizationId(self::newIdentity());
        $this->recorder()->record(OrganizationFact::locatedIn($this->account, $organization, 1, true, true, self::STRASBOURG, 'FR'));

        $this->recorder()->record(OrganizationFact::locatedIn($this->account, $organization, 2, true, true, self::LYON, 'FR'));

        $this->assertEquals(new OrganizationFact($this->account, $organization, 2, true, true, self::AUVERGNE_RHONE_ALPES), $this->repository()->find(self::VERSION, $this->organization($organization, 0)));
        $this->assertEquals([new RegionFigure(self::AUVERGNE_RHONE_ALPES, 'Auvergne-Rhône-Alpes', 1)], $this->figures()->leadingRegions);
    }

    public function testAnExchangeMovedToAnotherMonthLeavesTheFormerOne(): void
    {
        $exchange = new ExchangeId(self::newIdentity());
        $this->recorder()->record(new ExchangeFact($this->account, $exchange, 1, true, true, new \DateTimeImmutable(self::SEPTEMBER)));

        $this->recorder()->record(new ExchangeFact($this->account, $exchange, 2, true, true, new \DateTimeImmutable(self::OCTOBER)));

        $this->assertSame([1, 0], [$this->figures()->exchanges, $this->figures(self::SEPTEMBER)->exchangesThisMonth]);
        $this->assertSame(1, $this->figures(self::OCTOBER)->exchangesThisMonth);
    }

    public function testTheExchangesAreReadInEachOfTheMonthsShown(): void
    {
        $this->recorder()->record(new ExchangeFact($this->account, new ExchangeId(self::newIdentity()), 1, true, true, new \DateTimeImmutable(self::SEPTEMBER)));
        $this->recorder()->record(new ExchangeFact($this->account, new ExchangeId(self::newIdentity()), 1, true, true, new \DateTimeImmutable(self::OCTOBER)));
        $this->recorder()->record(new ExchangeFact($this->account, new ExchangeId(self::newIdentity()), 1, true, true, new \DateTimeImmutable(self::OCTOBER)));

        $this->assertEquals([
            new MonthFigure('2026-05', 0),
            new MonthFigure('2026-06', 0),
            new MonthFigure('2026-07', 0),
            new MonthFigure('2026-08', 0),
            new MonthFigure('2026-09', 1),
            new MonthFigure('2026-10', 2),
        ], $this->figures(self::OCTOBER)->exchangesByMonth);
    }

    public function testAPlannedExchangeCountsOnceHeld(): void
    {
        $exchange = new ExchangeId(self::newIdentity());
        $this->recorder()->record(new ExchangeFact($this->account, $exchange, 1, true, false, new \DateTimeImmutable(self::OCTOBER)));
        $this->assertSame([0, 0], [$this->figures()->exchanges, $this->figures(self::OCTOBER)->exchangesThisMonth]);

        $this->recorder()->record(new ExchangeFact($this->account, $exchange, 2, true, true, new \DateTimeImmutable(self::OCTOBER)));

        $this->assertSame([1, 1], [$this->figures()->exchanges, $this->figures(self::OCTOBER)->exchangesThisMonth]);
    }

    public function testSeveralFactsOfAnAccountInOneUnitAllCount(): void
    {
        $unitOfWork = self::service(DynamoUnitOfWork::class);
        $unitOfWork->begin();
        $this->recorder()->record(new ExchangeFact($this->account, new ExchangeId(self::newIdentity()), 1, true, true, new \DateTimeImmutable(self::OCTOBER)));
        $this->recorder()->record(new ExchangeFact($this->account, new ExchangeId(self::newIdentity()), 1, true, true, new \DateTimeImmutable(self::OCTOBER)));
        $unitOfWork->commit();
        $unitOfWork->discard();

        $this->assertSame([2, 2], [$this->figures(self::OCTOBER)->exchanges, $this->figures(self::OCTOBER)->exchangesThisMonth]);
    }

    public function testAnOpportunitysFactIsKeptAsRecorded(): void
    {
        $fact = new OpportunityFact($this->account, new OpportunityId(self::newIdentity()), 3, true, [new StagePassage('discovery', 4 * self::A_DAY)], 'lost', 'price');

        $this->recorder()->record($fact);

        $this->assertEquals($fact, $this->repository()->find(self::VERSION, $fact));
    }

    public function testTheOpportunitiesMakeTheirFigures(): void
    {
        $this->recorder()->record(new OpportunityFact($this->account, new OpportunityId(self::newIdentity()), 1, true, [new StagePassage('discovery', 4 * self::A_DAY)], 'lost', 'price'));
        $this->recorder()->record(new OpportunityFact($this->account, new OpportunityId(self::newIdentity()), 1, true, [new StagePassage('discovery', 10 * self::A_DAY), new StagePassage('proposal', 2 * self::A_DAY)], 'won'));

        $this->assertEquals(new OpportunityFigures(1, 1, ['price' => 1], ['discovery' => 14 * self::A_DAY, 'proposal' => 2 * self::A_DAY], ['discovery' => 2, 'proposal' => 1]), $this->figures()->opportunities);
    }

    public function testAnErasedOpportunityLeavesItsFigures(): void
    {
        $opportunity = new OpportunityId(self::newIdentity());
        $this->recorder()->record(new OpportunityFact($this->account, $opportunity, 1, true, [new StagePassage('discovery', 4 * self::A_DAY)], 'lost', 'price'));

        $this->recorder()->record(new OpportunityFact($this->account, $opportunity, 0, false));

        $this->assertEquals(new OpportunityFigures(), $this->figures()->opportunities);
    }

    private function organization(OrganizationId $id, int $revision, bool $located = false): OrganizationFact
    {
        return new OrganizationFact($this->account, $id, $revision, true, $located);
    }

    private function figures(string $at = self::OCTOBER): FiguresResponse
    {
        return self::service(FiguresRetriever::class)->of(self::VERSION, $this->account, Month::of(new \DateTimeImmutable($at)));
    }

    private function recorder(): FactRecorder
    {
        return self::service(FactRecorder::class);
    }

    private function repository(): FactRepository
    {
        return self::service(FactRepository::class);
    }

    private function reportingTable(): Table
    {
        return self::tableOf('reporting');
    }

    /**
     * The repository with the unit of work of another request: what it writes is sent at once.
     */
    private function factsOfAnotherRequest(): DynamoFactRepository
    {
        return new DynamoFactRepository($this->asAnotherRequest($this->reportingTable()), self::service(ClockInterface::class, 'app.commit_clock'));
    }
}
