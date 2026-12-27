<?php

declare(strict_types=1);

namespace Tests\App\Sales;

use App\Sales\Persistence\DynamoOpportunityRepository;
use App\Sales\Persistence\OpportunityDocument;
use App\Shared\Persistence\ConditionFailed;
use App\Shared\Persistence\DynamoUnitOfWork;
use Prospecter\Core\Sales\Application\Opportunity\HistoryFilter;
use Prospecter\Core\Sales\Application\Port\OpportunitiesOfExchangeRetriever;
use Prospecter\Core\Sales\Application\Port\OpportunitiesOfInterlocutorRetriever;
use Prospecter\Core\Sales\Application\Port\OpportunitiesOfOrganizationRetriever;
use Prospecter\Core\Sales\Application\Port\OpportunitySheetRetriever;
use Prospecter\Core\Sales\Domain\Exception\UnknownOpportunity;
use Prospecter\Core\Sales\Domain\Model\ContactId;
use Prospecter\Core\Sales\Domain\Model\Deal;
use Prospecter\Core\Sales\Domain\Model\Engagement;
use Prospecter\Core\Sales\Domain\Model\ExchangeFact;
use Prospecter\Core\Sales\Domain\Model\ExchangeId;
use Prospecter\Core\Sales\Domain\Model\LinkableExchange;
use Prospecter\Core\Sales\Domain\Model\LossReason;
use Prospecter\Core\Sales\Domain\Model\Opportunity;
use Prospecter\Core\Sales\Domain\Model\OpportunityId;
use Prospecter\Core\Sales\Domain\Model\OpportunityName;
use Prospecter\Core\Sales\Domain\Model\OpportunityStage;
use Prospecter\Core\Sales\Domain\Model\OrganizationId;
use Prospecter\Core\Sales\Domain\Model\Revision;
use Prospecter\Core\Sales\Domain\Port\DealOrganizations;
use Prospecter\Core\Sales\Domain\Repository\ExchangeFactRepository;
use Prospecter\Core\Sales\Domain\Repository\OpportunityRepository;
use Prospecter\Core\SharedKernel\Domain\Gesture\Gesture;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Tests\App\Base\ApiTestCase;
use Tests\App\Double\EveryContactIsAnInterlocutor;

/**
 * An account's opportunities in its partition of Sales' table (ADR 0263): restored as saved, read without being
 * restored, every one of the account at once and filtered, none of another account. Each keeps the exchanges it links.
 */
class DynamoOpportunityRepositoryTest extends ApiTestCase
{
    private const string SAFRAN = '0190a1c0-0000-7000-8000-00000000050a';
    private const string ALTEN = '0190a1c0-0000-7000-8000-0000000005a1';
    private const string NICOLAS = '0190a1c0-0000-7000-8000-00000000c0c0';
    private const string EXCHANGE = '0190a1c0-0000-7000-8000-000000000e0e';
    private const string CALL = '0190a1c0-0000-7000-8000-000000000ca1';

    private AccountId $account;

    protected function setUp(): void
    {
        parent::setUp();
        $this->account = new AccountId(self::newIdentity());
    }

    public function testAnOpenOpportunityIsRestoredAsSaved(): void
    {
        $opportunity = $this->anOpportunity('Audit SI 2027', endClient: self::ALTEN, interlocutor: self::NICOLAS);
        $opportunity->moveTo(OpportunityStage::Proposal, new MemberId(self::newIdentity()), new \DateTimeImmutable('2026-12-11 09:00:00'));
        $this->repository()->save($opportunity);
        $opportunity->releaseEvents();

        $this->assertEquals($opportunity, $this->repository()->get($this->account, $opportunity->id()));
    }

    public function testALostOpportunityIsRestoredAsSaved(): void
    {
        $opportunity = $this->anOpportunity('Audit SI 2027');
        $opportunity->lose(LossReason::Timing, 'Budget reporté', new MemberId(self::newIdentity()), new \DateTimeImmutable('2026-12-11 09:00:00'));
        $this->repository()->save($opportunity);
        $opportunity->releaseEvents();

        $this->assertEquals($opportunity, $this->repository()->get($this->account, $opportunity->id()));
    }

    public function testAWonOpportunityIsRestoredAsSaved(): void
    {
        $opportunity = $this->anOpportunity('Audit SI 2027');
        $opportunity->win(new MemberId(self::newIdentity()), new \DateTimeImmutable('2026-12-11 09:00:00'));
        $this->repository()->save($opportunity);
        $opportunity->releaseEvents();

        $this->assertEquals($opportunity, $this->repository()->get($this->account, $opportunity->id()));
    }

    public function testItsSheetSaysWhatItEngagesAndWhatItsStateOffers(): void
    {
        $opportunity = $this->anOpportunity('Audit SI 2027', endClient: self::ALTEN, interlocutor: self::NICOLAS);
        $this->repository()->save($opportunity);

        $sheet = $this->retriever()->get($this->account, $opportunity->id());

        $this->assertSame(
            [$this->account->value, 'Audit SI 2027', self::SAFRAN, self::ALTEN, self::NICOLAS, self::EXCHANGE, 'discovery', 65000, '2027-01-04', 60, 3900000, null],
            [$sheet->accountId, $sheet->name, $sheet->organizationId, $sheet->endClientId, $sheet->interlocutorId, $sheet->openedFromExchangeId, $sheet->stage, $sheet->dailyRate, $sheet->startsOn?->format('Y-m-d'), $sheet->days, $sheet->estimatedAmount, $sheet->outcome],
        );
        $this->assertSame(['MoveOpportunity', 'WinOpportunity', 'LoseOpportunity', 'ReviseOpportunity', 'EraseOpportunity', 'LinkExchange', 'UnlinkExchange'], $sheet->possibleIntents);
    }

    public function testTheSheetOfALostOneSaysWhyAndWhen(): void
    {
        $opportunity = $this->anOpportunity('Audit SI 2027');
        $opportunity->lose(LossReason::Timing, 'Budget reporté', new MemberId(self::newIdentity()), new \DateTimeImmutable('2026-12-11 09:00:00'));
        $this->repository()->save($opportunity);

        $sheet = $this->retriever()->get($this->account, $opportunity->id());

        $this->assertSame(['lost', 'timing', 'Budget reporté', true], [$sheet->outcome, $sheet->lossReason, $sheet->lossComment, new \DateTimeImmutable('2026-12-11 09:00:00') == $sheet->closedAt]);
    }

    public function testItsNotesAreRestoredAsSaved(): void
    {
        $opportunity = $this->anOpportunityWithNotes('Chez ACME, appel d\'offres en mars');
        $this->repository()->save($opportunity);
        $opportunity->releaseEvents();

        $this->assertEquals($opportunity, $this->repository()->get($this->account, $opportunity->id()));
    }

    public function testItsSheetGivesItsNotes(): void
    {
        $opportunity = $this->anOpportunityWithNotes('Chez ACME, appel d\'offres en mars');
        $this->repository()->save($opportunity);

        $this->assertSame('Chez ACME, appel d\'offres en mars', $this->retriever()->get($this->account, $opportunity->id())->notes);
    }

    public function testAnotherAccountsOpportunityIsUnknown(): void
    {
        $opportunity = $this->anOpportunity('Audit SI 2027');
        $this->repository()->save($opportunity);

        $this->expectException(UnknownOpportunity::class);

        $this->retriever()->get(new AccountId(self::newIdentity()), $opportunity->id());
    }

    public function testARemovedOpportunityIsGone(): void
    {
        $opportunity = $this->anOpportunity('Audit SI 2027');
        $this->repository()->save($opportunity);

        $this->repository()->remove($opportunity);

        $this->assertNull($this->repository()->find($this->account, $opportunity->id()));
    }

    public function testThePipelineReadsTheOpenOnesOfTheAccountOnly(): void
    {
        $open = $this->anOpportunity('TMA 2027');
        $won = $this->anOpportunity('Audit SI 2027');
        $won->win(new MemberId(self::newIdentity()), new \DateTimeImmutable('2026-12-11 09:00:00'));
        $elsewhere = $this->anOpportunity('Mission PLM', account: new AccountId(self::newIdentity()));
        array_map($this->repository()->save(...), [$open, $won, $elsewhere]);

        $this->assertSame(['TMA 2027'], array_column($this->retriever()->openOf($this->account)->opportunities, 'name'));
    }

    public function testTheOpenOnesKeepTheirLinkedExchangesFactsFromSalesTable(): void
    {
        $this->anOpportunityLinkingTheCall('Audit SI 2027');
        $this->facts()->save(new ExchangeFact($this->account, new ExchangeId(self::CALL), 2, true, 'planned', new \DateTimeImmutable('2027-01-15 09:00:00')));

        $open = $this->retriever()->openOf($this->account);

        $this->assertEquals(new \DateTimeImmutable('2027-01-15 09:00:00'), $open->lastActivityOf($open->opportunities[0]));
    }

    public function testTheOpenOnesComeTheOldestLastActivityFirst(): void
    {
        $this->repository()->save($this->anOpportunity('Audit SI 2027'));
        $this->anOpportunityLinkingTheCall('TMA 2027');

        $this->assertSame(['Audit SI 2027', 'TMA 2027'], array_column($this->retriever()->openOf($this->account)->opportunities, 'name'));
    }

    public function testTheHistoryReadsTheClosedOnesOfTheAccountOnlyTheLastClosedFirst(): void
    {
        $open = $this->anOpportunity('TMA 2027');
        $won = $this->anOpportunity('Audit SI 2027');
        $won->win(new MemberId(self::newIdentity()), new \DateTimeImmutable('2026-12-11 09:00:00'));
        $lost = $this->anOpportunity('Refonte e-commerce');
        $lost->lose(LossReason::Price, null, new MemberId(self::newIdentity()), new \DateTimeImmutable('2026-12-12 09:00:00'));
        $elsewhere = $this->anOpportunity('Mission PLM', account: new AccountId(self::newIdentity()));
        $elsewhere->win(new MemberId(self::newIdentity()), new \DateTimeImmutable('2026-12-11 09:00:00'));
        array_map($this->repository()->save(...), [$open, $won, $lost, $elsewhere]);

        $history = $this->retriever()->historyOf($this->account, new HistoryFilter(null, null, null), null, 20);

        $this->assertSame([['Refonte e-commerce', 'Audit SI 2027'], null], [array_column($history->opportunities, 'name'), $history->next]);
    }

    public function testAnOrganizationsOnesAreThoseItDealsInOrIsTheEndClientOf(): void
    {
        $this->theOpportunitiesOfSafranAndAlten();

        $involving = array_column($this->retriever()->involving($this->account, new OrganizationId(self::SAFRAN)), 'name');
        sort($involving);

        $this->assertSame(['Mission PLM', 'TMA 2027'], $involving);
    }

    public function testTheOnesDealingWithAnOrganizationLeaveOutThoseItIsTheEndClientOf(): void
    {
        [$dealing] = $this->theOpportunitiesOfSafranAndAlten();

        $this->assertSame([$dealing->id()->value], $this->organizationsOnes()->dealingWith($this->account, new OrganizationId(self::SAFRAN)));
    }

    public function testAContactsOnesAreThoseNamingItAsInterlocutor(): void
    {
        $this->theOpportunitiesOfNicolas();

        $this->assertSame(['Audit SI 2027'], array_column($this->retriever()->namingInterlocutor($this->account, new ContactId(self::NICOLAS)), 'name'));
    }

    public function testTheIdsOfTheOnesNamingAContactAreTheirsOnly(): void
    {
        $naming = $this->theOpportunitiesOfNicolas();

        $this->assertSame([$naming->id()->value], $this->interlocutorsOnes()->naming($this->account, new ContactId(self::NICOLAS)));
    }

    public function testItsLinkedExchangesAreRestoredAsSaved(): void
    {
        $opportunity = $this->anOpportunityLinkingTheCall('Audit SI 2027');

        $this->assertEquals($opportunity, $this->repository()->get($this->account, $opportunity->id()));
    }

    public function testItsSheetListsItsLinkedExchanges(): void
    {
        $opportunity = $this->anOpportunityLinkingTheCall('Audit SI 2027');

        $this->assertSame([self::CALL], $this->retriever()->get($this->account, $opportunity->id())->exchangeIds);
    }

    public function testTheIdsOfTheOnesLinkingAnExchangeAreTheirsOnly(): void
    {
        $linking = $this->anOpportunityLinkingTheCall('Audit SI 2027');
        $this->repository()->save($this->anOpportunity('TMA 2027'));

        $this->assertSame([$linking->id()->value], $this->exchangesOnes()->linking($this->account, new ExchangeId(self::CALL)));
    }

    public function testAnOpportunitySavedBeforeItLinkedExchangesLinksNone(): void
    {
        $document = OpportunityDocument::of($this->anOpportunity('Audit SI 2027'));
        unset($document['exchanges']);

        $this->assertSame([], OpportunityDocument::sheet($document)->exchangeIds);
    }

    public function testItsSheetGivesItsLastActivity(): void
    {
        $opportunity = $this->anOpportunity('Audit SI 2027');
        $opportunity->moveTo(OpportunityStage::Proposal, new MemberId(self::newIdentity()), new \DateTimeImmutable('2026-12-11 09:00:00'));
        $this->repository()->save($opportunity);

        $this->assertEquals(new \DateTimeImmutable('2026-12-11 09:00:00'), $this->retriever()->get($this->account, $opportunity->id())->lastActivityAt);
    }

    public function testAnOpportunitySavedBeforeItKeptItsLastActivityTakesItsLastChange(): void
    {
        $opportunity = $this->anOpportunity('Audit SI 2027');
        $opportunity->forgetInterlocutor(new \DateTimeImmutable('2026-12-12 09:00:00'));
        $document = OpportunityDocument::of($opportunity);
        unset($document['lastActivityAt']);

        $this->assertEquals(new \DateTimeImmutable('2026-12-12 09:00:00'), OpportunityDocument::sheet($document)->lastActivityAt);
    }

    private function anOpportunityWithNotes(string $notes): Opportunity
    {
        $opportunity = $this->anOpportunity('Audit SI 2027');
        $revision = new Revision(OpportunityName::of('Audit SI 2027'), null, null, Engagement::of(65000, new \DateTimeImmutable('2027-01-04'), 60), $notes);
        $opportunity->revise(new Gesture($this->account, new MemberId(self::newIdentity()), new \DateTimeImmutable('2026-12-11 09:00:00')), $revision, self::service(DealOrganizations::class), new EveryContactIsAnInterlocutor());

        return $opportunity;
    }

    public function testAnOpportunitySavedBeforeItHadNotesHasNone(): void
    {
        $opportunity = $this->anOpportunity('Audit SI 2027');
        $opportunity->releaseEvents();
        $document = OpportunityDocument::of($opportunity);
        unset($document['notes']);

        $this->assertEquals($opportunity, OpportunityDocument::opportunity($document));
    }

    private function anOpportunityLinkingTheCall(string $name): Opportunity
    {
        $opportunity = $this->anOpportunity($name);
        $opportunity->linkExchange(new LinkableExchange(new ExchangeId(self::CALL), [new OrganizationId(self::SAFRAN)]), new MemberId(self::newIdentity()), new \DateTimeImmutable('2026-12-11 09:00:00'));
        $this->repository()->save($opportunity);
        $opportunity->releaseEvents();

        return $opportunity;
    }

    /**
     * Safran's own opportunity, one that Alten brings to Safran, and one of Alten only.
     *
     * @return list<Opportunity>
     */
    private function theOpportunitiesOfSafranAndAlten(): array
    {
        $opportunities = [
            $this->anOpportunity('TMA 2027'),
            $this->anOpportunity('Mission PLM', organization: self::ALTEN, endClient: self::SAFRAN),
            $this->anOpportunity('Refonte', organization: self::ALTEN),
        ];
        array_map($this->repository()->save(...), $opportunities);

        return $opportunities;
    }

    /**
     * One opportunity naming Nicolas as its interlocutor, and another one naming nobody: returns the first.
     */
    private function theOpportunitiesOfNicolas(): Opportunity
    {
        $naming = $this->anOpportunity('Audit SI 2027', interlocutor: self::NICOLAS);
        array_map($this->repository()->save(...), [$naming, $this->anOpportunity('TMA 2027')]);

        return $naming;
    }

    public function testAnOpportunityChangedSinceItWasReadIsNotSavedOverTheChange(): void
    {
        $opportunity = $this->anOpportunity('Audit SI 2027');
        $this->repository()->save($opportunity);
        $unitOfWork = self::service(DynamoUnitOfWork::class);
        $unitOfWork->begin();
        $read = $this->repository()->get($this->account, $opportunity->id());
        $this->anotherRequestMoves($opportunity->id(), OpportunityStage::Negotiation);
        $read->moveTo(OpportunityStage::Proposal, new MemberId(self::newIdentity()), new \DateTimeImmutable('2026-12-11 09:00:00'));
        $this->repository()->save($read);

        try {
            $unitOfWork->commit();
            $this->fail('The save was expected to be cancelled');
        } catch (ConditionFailed) {
            $unitOfWork->discard();
        }

        $this->assertSame('negotiation', $this->retriever()->get($this->account, $opportunity->id())->stage);
    }

    public function testAnOpportunityChangedSinceItWasReadIsNotRemovedOverTheChange(): void
    {
        $opportunity = $this->anOpportunity('Audit SI 2027');
        $this->repository()->save($opportunity);
        $unitOfWork = self::service(DynamoUnitOfWork::class);
        $unitOfWork->begin();
        $read = $this->repository()->get($this->account, $opportunity->id());
        $this->anotherRequestMoves($opportunity->id(), OpportunityStage::Negotiation);
        $this->repository()->remove($read);

        try {
            $unitOfWork->commit();
            $this->fail('The removal was expected to be cancelled');
        } catch (ConditionFailed) {
            $unitOfWork->discard();
        }

        $this->assertSame('negotiation', $this->retriever()->get($this->account, $opportunity->id())->stage);
    }

    private function anotherRequestMoves(OpportunityId $id, OpportunityStage $stage): void
    {
        $opportunities = new DynamoOpportunityRepository($this->asAnotherRequest(self::tableOf('sales')));
        $moving = $opportunities->get($this->account, $id);
        $moving->moveTo($stage, new MemberId(self::newIdentity()), new \DateTimeImmutable('2026-12-11 08:00:00'));
        $opportunities->save($moving);
    }

    private function anOpportunity(string $name, string $organization = self::SAFRAN, ?string $endClient = null, ?string $interlocutor = null, ?AccountId $account = null): Opportunity
    {
        $deal = new Deal(
            OpportunityName::of($name),
            new OrganizationId($organization),
            null === $endClient ? null : new OrganizationId($endClient),
            null === $interlocutor ? null : new ContactId($interlocutor),
            Engagement::of(65000, new \DateTimeImmutable('2027-01-04'), 60),
            new ExchangeId(self::EXCHANGE),
        );

        return Opportunity::open(
            new Gesture($account ?? $this->account, new MemberId(self::newIdentity()), new \DateTimeImmutable('2026-12-10 10:00:00')),
            new OpportunityId(self::newIdentity()),
            $deal,
            new EveryContactIsAnInterlocutor(),
        );
    }

    private function repository(): OpportunityRepository
    {
        return self::service(OpportunityRepository::class);
    }

    private function facts(): ExchangeFactRepository
    {
        return self::service(ExchangeFactRepository::class);
    }

    private function retriever(): OpportunitySheetRetriever
    {
        return self::service(OpportunitySheetRetriever::class);
    }

    private function organizationsOnes(): OpportunitiesOfOrganizationRetriever
    {
        return self::service(OpportunitiesOfOrganizationRetriever::class);
    }

    private function exchangesOnes(): OpportunitiesOfExchangeRetriever
    {
        return self::service(OpportunitiesOfExchangeRetriever::class);
    }

    private function interlocutorsOnes(): OpportunitiesOfInterlocutorRetriever
    {
        return self::service(OpportunitiesOfInterlocutorRetriever::class);
    }
}
