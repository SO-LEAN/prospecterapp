<?php

declare(strict_types=1);

namespace Tests\App\Sales;

use Prospecter\Core\Sales\Application\Port\OpportunityFactsRetriever;
use Prospecter\Core\Sales\Contract\Service\ListOpportunityFacts\OpportunityFactsResponse;
use Prospecter\Core\Sales\Domain\Exception\UnknownOpportunity;
use Prospecter\Core\Sales\Domain\Model\ContactId;
use Prospecter\Core\Sales\Domain\Model\Deal;
use Prospecter\Core\Sales\Domain\Model\Engagement;
use Prospecter\Core\Sales\Domain\Model\LossReason;
use Prospecter\Core\Sales\Domain\Model\Opportunity;
use Prospecter\Core\Sales\Domain\Model\OpportunityId;
use Prospecter\Core\Sales\Domain\Model\OpportunityName;
use Prospecter\Core\Sales\Domain\Model\OpportunityStage;
use Prospecter\Core\Sales\Domain\Model\OrganizationId;
use Prospecter\Core\Sales\Domain\Repository\OpportunityRepository;
use Prospecter\Core\SharedKernel\Domain\Gesture\Gesture;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Tests\App\Base\ApiTestCase;
use Tests\App\Double\EveryContactIsAnInterlocutor;

/**
 * The facts of the opportunities, read from the items `DynamoOpportunityRepository` writes: the revision it increments
 * at each save, the organization, the stages and the outcome, the opportunities of an account by slice.
 */
class DynamoOpportunityFactsRetrieverTest extends ApiTestCase
{
    private const string SAFRAN = '0190a1c0-0000-7000-8000-00000000050a';
    private const string OPENED = '2026-12-10 10:00:00 UTC';
    private const string MOVED = '2026-12-14 16:30:00 UTC';
    private const string CLOSED = '2026-12-18 11:00:00 UTC';

    private AccountId $account;
    private MemberId $member;

    protected function setUp(): void
    {
        parent::setUp();
        $this->account = new AccountId(self::newIdentity());
        $this->member = new MemberId(self::newIdentity());
    }

    public function testEachSaveIsANewRevisionWithTheStagesAndTheOutcome(): void
    {
        $opportunity = $this->anOpportunity();
        $this->opportunities()->save($opportunity);
        $opportunity->moveTo(OpportunityStage::Proposal, $this->member, new \DateTimeImmutable(self::MOVED));
        $opportunity->lose(LossReason::Price, 'Trop cher', $this->member, new \DateTimeImmutable(self::CLOSED));
        $this->opportunities()->save($opportunity);

        $this->assertEquals(
            new OpportunityFactsResponse($opportunity->id()->value, self::SAFRAN, 2, true, ['discovery', 'proposal'], [new \DateTimeImmutable(self::OPENED), new \DateTimeImmutable(self::MOVED)], 'lost', 'price', new \DateTimeImmutable(self::CLOSED)),
            $this->retriever()->of($this->account, $opportunity->id()),
        );
    }

    public function testTheFactsNameTheInterlocutor(): void
    {
        $nicolas = new ContactId(self::newIdentity());
        $opportunity = $this->anOpportunity($nicolas);
        $this->opportunities()->save($opportunity);

        $this->assertSame($nicolas->value, $this->retriever()->of($this->account, $opportunity->id())->interlocutorId);
    }

    public function testARemovedOpportunityIsUnknown(): void
    {
        $opportunity = $this->anOpportunity();
        $this->opportunities()->save($opportunity);
        $this->opportunities()->remove($opportunity);

        $this->expectException(UnknownOpportunity::class);
        $this->expectExceptionMessageIsOrContains(sprintf('Opportunity %s not found', $opportunity->id()->value));

        $this->retriever()->of($this->account, $opportunity->id());
    }

    public function testTheFactsOfAnAccountComeBySliceNewestFirst(): void
    {
        $opportunities = [$this->anOpportunity(), $this->anOpportunity(), $this->anOpportunity()];
        array_walk($opportunities, $this->opportunities()->save(...));

        $first = $this->retriever()->sliceOf($this->account, null, 2);
        $next = $this->retriever()->sliceOf($this->account, $first->next, 2);

        $this->assertSame([$opportunities[2]->id()->value, $opportunities[1]->id()->value], self::idsOf($first->content));
        $this->assertSame([$opportunities[0]->id()->value], self::idsOf($next->content));
        $this->assertNull($next->next);
    }

    /**
     * @param list<OpportunityFactsResponse> $facts
     *
     * @return list<string>
     */
    private static function idsOf(array $facts): array
    {
        return array_map(static fn (OpportunityFactsResponse $opportunity): string => $opportunity->opportunityId, $facts);
    }

    private function anOpportunity(?ContactId $interlocutor = null): Opportunity
    {
        $deal = new Deal(OpportunityName::of('Audit SI 2027'), new OrganizationId(self::SAFRAN), null, $interlocutor, Engagement::of(null, null, null));

        return Opportunity::open(new Gesture($this->account, $this->member, new \DateTimeImmutable(self::OPENED)), new OpportunityId(self::newIdentity()), $deal, new EveryContactIsAnInterlocutor());
    }

    private function opportunities(): OpportunityRepository
    {
        return self::service(OpportunityRepository::class);
    }

    private function retriever(): OpportunityFactsRetriever
    {
        return self::service(OpportunityFactsRetriever::class);
    }
}
