<?php

declare(strict_types=1);

namespace Tests\Core\Domain;

use PHPUnit\Framework\TestCase;
use Prospecter\Core\Sales\Domain\Event\ExchangeLinked;
use Prospecter\Core\Sales\Domain\Event\ExchangeUnlinked;
use Prospecter\Core\Sales\Domain\Event\OpportunityErased;
use Prospecter\Core\Sales\Domain\Event\OpportunityLost;
use Prospecter\Core\Sales\Domain\Event\OpportunityMoved;
use Prospecter\Core\Sales\Domain\Event\OpportunityOpened;
use Prospecter\Core\Sales\Domain\Event\OpportunityRevised;
use Prospecter\Core\Sales\Domain\Event\OpportunityWon;
use Prospecter\Core\Sales\Domain\Exception\ClosedOpportunity;
use Prospecter\Core\Sales\Domain\Model\ContactId;
use Prospecter\Core\Sales\Domain\Model\Deal;
use Prospecter\Core\Sales\Domain\Model\Engagement;
use Prospecter\Core\Sales\Domain\Model\ExchangeId;
use Prospecter\Core\Sales\Domain\Model\LinkableExchange;
use Prospecter\Core\Sales\Domain\Model\LossReason;
use Prospecter\Core\Sales\Domain\Model\Opportunity;
use Prospecter\Core\Sales\Domain\Model\OpportunityId;
use Prospecter\Core\Sales\Domain\Model\OpportunityIntent;
use Prospecter\Core\Sales\Domain\Model\OpportunityName;
use Prospecter\Core\Sales\Domain\Model\OpportunityStage;
use Prospecter\Core\Sales\Domain\Model\OrganizationId;
use Prospecter\Core\Sales\Domain\Model\Revision;
use Prospecter\Core\Sales\Domain\Port\DealOrganizations;
use Prospecter\Core\Sales\Domain\Port\Interlocutors;
use Prospecter\Core\Sales\Domain\Rule\OpportunityPossibilities;
use Prospecter\Core\SharedKernel\Domain\Event\DomainEvent;
use Prospecter\Core\SharedKernel\Domain\Gesture\Gesture;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * An opportunity refuses each intention exactly when its state does not allow it: once closed, it is only revised or
 * erased. Otherwise, the intention records its event.
 */
final class OpportunityIntentsTest extends TestCase
{
    private const string ACCOUNT = '0190a1c0-0000-7000-8000-000000000001';
    private const string MEMBER = '0190a1c0-0000-7000-8000-000000000002';
    private const string OPPORTUNITY = '0190a1c0-0000-7000-8000-000000000003';
    private const string ORGANIZATION = '0190a1c0-0000-7000-8000-000000000004';
    private const string EXCHANGE = '0190a1c0-0000-7000-8000-000000000006';
    private const string NOW = '2026-12-10 10:00';

    public function testAnOpenOpportunityOffersEveryIntent(): void
    {
        $this->assertSame(OpportunityIntent::cases(), OpportunityPossibilities::given(closed: false));
    }

    public function testAClosedOpportunityIsOnlyRevisedErasedOrLinkedToItsExchanges(): void
    {
        $this->assertSame([OpportunityIntent::ReviseOpportunity, OpportunityIntent::EraseOpportunity, OpportunityIntent::LinkExchange, OpportunityIntent::UnlinkExchange], OpportunityPossibilities::given(closed: true));
    }

    public function testOpeningRecordsItsEvent(): void
    {
        $this->assertRecorded(OpportunityOpened::class, $this->anOpenOpportunity());
    }

    public function testMovingRecordsItsEvent(): void
    {
        $opportunity = $this->anOpenOpportunity();
        $opportunity->moveTo(OpportunityStage::Proposal, $this->member(), $this->now());

        $this->assertRecorded(OpportunityMoved::class, $opportunity);
    }

    public function testWinningRecordsItsEvent(): void
    {
        $opportunity = $this->anOpenOpportunity();
        $opportunity->win($this->member(), $this->now());

        $this->assertRecorded(OpportunityWon::class, $opportunity);
    }

    public function testLosingRecordsItsEvent(): void
    {
        $opportunity = $this->anOpenOpportunity();
        $opportunity->lose(LossReason::Timing, null, $this->member(), $this->now());

        $this->assertRecorded(OpportunityLost::class, $opportunity);
    }

    public function testRevisingAClosedOpportunityRecordsItsEvent(): void
    {
        $opportunity = $this->aWonOpportunity();
        $opportunity->revise($this->gesture(), new Revision(OpportunityName::of('Audit SI 2028'), null, null, Engagement::of(null, null, null), null), $this->organizations(), $this->interlocutors());

        $this->assertRecorded(OpportunityRevised::class, $opportunity);
    }

    public function testErasingAClosedOpportunityRecordsItsEvent(): void
    {
        $opportunity = $this->aWonOpportunity();
        $opportunity->erase($this->member(), $this->now());

        $this->assertRecorded(OpportunityErased::class, $opportunity);
    }

    public function testLinkingAnExchangeToAClosedOpportunityRecordsItsEvent(): void
    {
        $opportunity = $this->aWonOpportunity();
        $opportunity->linkExchange($this->anExchangeOfItsOrganization(), $this->member(), $this->now());

        $this->assertRecorded(ExchangeLinked::class, $opportunity);
    }

    public function testUnlinkingAnExchangeFromAClosedOpportunityRecordsItsEvent(): void
    {
        $opportunity = $this->anOpenOpportunity();
        $opportunity->linkExchange($this->anExchangeOfItsOrganization(), $this->member(), $this->now());
        $opportunity->win($this->member(), $this->now());
        $opportunity->unlinkExchange(new ExchangeId(self::EXCHANGE), $this->member(), $this->now());

        $this->assertRecorded(ExchangeUnlinked::class, $opportunity);
    }

    private function anExchangeOfItsOrganization(): LinkableExchange
    {
        return new LinkableExchange(new ExchangeId(self::EXCHANGE), [new OrganizationId(self::ORGANIZATION)]);
    }

    public function testAClosedOpportunityDoesNotMove(): void
    {
        $opportunity = $this->aWonOpportunity();

        $this->assertRefusedAsClosed(fn () => $opportunity->moveTo(OpportunityStage::Proposal, $this->member(), $this->now()));
    }

    public function testAClosedOpportunityIsNotWonAgain(): void
    {
        $opportunity = $this->aWonOpportunity();

        $this->assertRefusedAsClosed(fn () => $opportunity->win($this->member(), $this->now()));
    }

    public function testAClosedOpportunityIsNotLost(): void
    {
        $opportunity = $this->aWonOpportunity();

        $this->assertRefusedAsClosed(fn () => $opportunity->lose(LossReason::Price, null, $this->member(), $this->now()));
    }

    private function assertRefusedAsClosed(\Closure $intent): void
    {
        try {
            $intent();
            $this->fail('A closed opportunity should have refused');
        } catch (ClosedOpportunity $refusal) {
            $this->assertSame(['A closed opportunity is neither moved, won nor lost again', ['opportunity' => self::OPPORTUNITY]], [$refusal->getMessage(), $refusal->context]);
        }
    }

    /**
     * @param class-string<DomainEvent> $event
     */
    private function assertRecorded(string $event, Opportunity $opportunity): void
    {
        $this->assertContains($event, array_map(static fn (DomainEvent $recorded): string => $recorded::class, $opportunity->releaseEvents()));
    }

    private function aWonOpportunity(): Opportunity
    {
        $opportunity = $this->anOpenOpportunity();
        $opportunity->win($this->member(), $this->now());
        $opportunity->releaseEvents();

        return $opportunity;
    }

    private function anOpenOpportunity(): Opportunity
    {
        $deal = new Deal(OpportunityName::of('Audit SI 2027'), new OrganizationId(self::ORGANIZATION), null, null, Engagement::of(null, null, null));

        return Opportunity::open($this->gesture(), new OpportunityId(self::OPPORTUNITY), $deal, $this->interlocutors());
    }

    private function gesture(): Gesture
    {
        return new Gesture(new AccountId(self::ACCOUNT), $this->member(), $this->now());
    }

    private function member(): MemberId
    {
        return new MemberId(self::MEMBER);
    }

    private function now(): \DateTimeImmutable
    {
        return new \DateTimeImmutable(self::NOW);
    }

    private function organizations(): DealOrganizations
    {
        return new class implements DealOrganizations {
            /**
             * @return list<OrganizationId>
             */
            public function prospectedAmong(AccountId $accountId, array $organizations): array
            {
                return $organizations;
            }
        };
    }

    private function interlocutors(): Interlocutors
    {
        return new class implements Interlocutors {
            public function isAContactOf(AccountId $accountId, ContactId $contact, OrganizationId $organization): bool
            {
                return false;
            }
        };
    }
}
