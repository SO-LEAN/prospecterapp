<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Domain\Model;

use Prospecter\Core\Sales\Domain\Event\ExchangeLinked;
use Prospecter\Core\Sales\Domain\Event\ExchangeUnlinked;
use Prospecter\Core\Sales\Domain\Event\InterlocutorForgotten;
use Prospecter\Core\Sales\Domain\Event\OpportunityErased;
use Prospecter\Core\Sales\Domain\Event\OpportunityLost;
use Prospecter\Core\Sales\Domain\Event\OpportunityMoved;
use Prospecter\Core\Sales\Domain\Event\OpportunityOpened;
use Prospecter\Core\Sales\Domain\Event\OpportunityRevised;
use Prospecter\Core\Sales\Domain\Event\OpportunityWon;
use Prospecter\Core\Sales\Domain\Exception\ClosedOpportunity;
use Prospecter\Core\Sales\Domain\Exception\ExchangeOfAnotherOrganization;
use Prospecter\Core\Sales\Domain\Exception\NotAContactOfTheOrganization;
use Prospecter\Core\Sales\Domain\Exception\UnknownOrganization;
use Prospecter\Core\Sales\Domain\Port\DealOrganizations;
use Prospecter\Core\Sales\Domain\Port\Interlocutors;
use Prospecter\Core\Sales\Domain\Rule\OpportunityPossibilities;
use Prospecter\Core\SharedKernel\Domain\Event\RecordsEvents;
use Prospecter\Core\SharedKernel\Domain\Event\ReleasesEvents;
use Prospecter\Core\SharedKernel\Domain\Gesture\Gesture;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

final class Opportunity implements ReleasesEvents
{
    use RecordsEvents;

    /** @var list<ExchangeId> in the order they were linked */
    private array $exchanges = [];

    private ?string $notes = null;

    private \DateTimeImmutable $lastActivityAt;

    /**
     * @param list<StageEntry> $stages
     */
    private function __construct(
        private readonly OpportunityId $id,
        private readonly AccountId $accountId,
        private readonly MemberId $author,
        private Deal $deal,
        private OpportunityStage $stage,
        private array $stages,
        private readonly \DateTimeImmutable $createdAt,
        private \DateTimeImmutable $modifiedAt,
        private ?Outcome $outcome = null,
    ) {
        $this->lastActivityAt = $createdAt;
    }

    /**
     * @throws NotAContactOfTheOrganization
     */
    public static function open(Gesture $gesture, OpportunityId $id, Deal $deal, Interlocutors $interlocutors): self
    {
        self::ensureTheInterlocutorIsAContact($gesture->accountId, $deal, $interlocutors);
        $opportunity = new self($id, $gesture->accountId, $gesture->by, $deal, OpportunityStage::Discovery, [new StageEntry(OpportunityStage::Discovery, $gesture->at)], $gesture->at, $gesture->at);
        $opportunity->recordThat(new OpportunityOpened($gesture->accountId, $gesture->by, $id, $gesture->at));

        return $opportunity;
    }

    /**
     * @throws ClosedOpportunity
     */
    public function moveTo(OpportunityStage $stage, MemberId $by, \DateTimeImmutable $at): void
    {
        $this->ensurePossible(OpportunityIntent::MoveOpportunity);
        if ($stage === $this->stage) {
            return;
        }
        $this->recordThat(new OpportunityMoved($this->accountId, $by, $this->id, $this->stage->value, $stage->value, $at));
        $this->stage = $stage;
        $this->stages[] = new StageEntry($stage, $at);
        $this->modifiedAt = $at;
        $this->lastActivityAt = $at;
    }

    /**
     * @throws ClosedOpportunity
     */
    public function win(MemberId $by, \DateTimeImmutable $at): void
    {
        $this->ensurePossible(OpportunityIntent::WinOpportunity);
        $this->close(Outcome::won($at), $at);
        $this->recordThat(new OpportunityWon($this->accountId, $by, $this->id, $this->stage->value, $at));
    }

    /**
     * @throws ClosedOpportunity
     */
    public function lose(LossReason $reason, ?string $comment, ?MemberId $by, \DateTimeImmutable $at): void
    {
        $this->ensurePossible(OpportunityIntent::LoseOpportunity);
        $this->close(Outcome::lost($reason, $comment, $at), $at);
        $this->recordThat(new OpportunityLost($this->accountId, $by, $this->id, $reason->value, $at));
    }

    /**
     * @throws UnknownOrganization
     * @throws NotAContactOfTheOrganization
     */
    public function revise(Gesture $gesture, Revision $revision, DealOrganizations $organizations, Interlocutors $interlocutors): void
    {
        $this->ensurePossible(OpportunityIntent::ReviseOpportunity);
        $this->ensureANewEndClientIsProspected($revision->endClient, $organizations);
        $deal = new Deal(
            $revision->name,
            $this->deal->organization,
            $revision->endClient,
            $revision->interlocutor,
            $revision->engagement,
            $this->deal->openedFrom,
        );
        if ($this->changesTheInterlocutor($deal)) {
            self::ensureTheInterlocutorIsAContact($this->accountId, $deal, $interlocutors);
        }
        $this->deal = $deal;
        $this->notes = self::notesOf($revision->notes);
        $this->modifiedAt = $gesture->at;
        $this->lastActivityAt = $gesture->at;
        $this->recordThat(new OpportunityRevised($this->accountId, $gesture->by, $this->id, $gesture->at));
    }

    public function erase(MemberId $by, \DateTimeImmutable $at): void
    {
        $this->ensurePossible(OpportunityIntent::EraseOpportunity);
        $this->recordThat(new OpportunityErased($this->accountId, $by, $this->id, $at, $this->deal->organization));
    }

    /**
     * @throws ClosedOpportunity
     */
    public function abandon(\DateTimeImmutable $at): void
    {
        $this->lose(LossReason::ProjectAbandoned, null, null, $at);
    }

    public function forgetInterlocutor(\DateTimeImmutable $at): void
    {
        $this->deal = $this->deal->withoutInterlocutor();
        $this->modifiedAt = $at;
        $this->recordThat(new InterlocutorForgotten($this->accountId, $this->id, $at));
    }

    /**
     * @throws ExchangeOfAnotherOrganization
     */
    public function linkExchange(LinkableExchange $exchange, ?MemberId $by, \DateTimeImmutable $at): void
    {
        $this->ensurePossible(OpportunityIntent::LinkExchange);
        if (!array_any($exchange->organizations, $this->involves(...))) {
            throw ExchangeOfAnotherOrganization::refused($exchange->id);
        }
        if ($this->links($exchange->id)) {
            return;
        }
        $this->exchanges[] = $exchange->id;
        $this->modifiedAt = $at;
        $this->lastActivityAt = $at;
        $this->recordThat(new ExchangeLinked($this->accountId, $by, $this->id, $exchange->id, $at));
    }

    public function unlinkExchange(ExchangeId $exchange, ?MemberId $by, \DateTimeImmutable $at): void
    {
        $this->ensurePossible(OpportunityIntent::UnlinkExchange);
        if (!$this->links($exchange)) {
            return;
        }
        $this->exchanges = array_values(array_filter($this->exchanges, static fn (ExchangeId $linked): bool => !$linked->equals($exchange)));
        $this->modifiedAt = $at;
        $this->recordThat(new ExchangeUnlinked($this->accountId, $by, $this->id, $exchange, $at));
    }

    #[\NoDiscard]
    public function links(ExchangeId $exchange): bool
    {
        return array_any($this->exchanges, static fn (ExchangeId $linked): bool => $linked->equals($exchange));
    }

    #[\NoDiscard]
    public function isOpen(): bool
    {
        return null === $this->outcome;
    }

    #[\NoDiscard]
    public function namesAsInterlocutor(ContactId $contact): bool
    {
        return true === $this->deal->interlocutor?->equals($contact);
    }

    public function id(): OpportunityId
    {
        return $this->id;
    }

    public function accountId(): AccountId
    {
        return $this->accountId;
    }

    #[\NoDiscard]
    private function involves(OrganizationId $organization): bool
    {
        return $this->deal->organization->equals($organization) || true === $this->deal->endClient?->equals($organization);
    }

    private function changesTheInterlocutor(Deal $deal): bool
    {
        $current = $this->deal->interlocutor;

        return null !== $deal->interlocutor && (null === $current || !$deal->interlocutor->equals($current));
    }

    private static function notesOf(?string $typed): ?string
    {
        return '' === trim($typed ?? '') ? null : $typed;
    }

    private function close(Outcome $outcome, \DateTimeImmutable $at): void
    {
        $this->outcome = $outcome;
        $this->modifiedAt = $at;
    }

    /**
     * @throws ClosedOpportunity
     */
    private function ensurePossible(OpportunityIntent $intent): void
    {
        if (!in_array($intent, OpportunityPossibilities::given(closed: !$this->isOpen()), true)) {
            throw ClosedOpportunity::refused($this->id);
        }
    }

    /**
     * @param list<OrganizationId> $organizations
     *
     * @throws UnknownOrganization
     */
    public static function ensureProspected(AccountId $accountId, array $organizations, DealOrganizations $dealOrganizations): void
    {
        $prospected = $dealOrganizations->prospectedAmong($accountId, $organizations);
        foreach ($organizations as $organization) {
            if (!array_any($prospected, static fn (OrganizationId $known): bool => $known->equals($organization))) {
                throw UnknownOrganization::identifiedBy($organization);
            }
        }
    }

    /**
     * @throws UnknownOrganization
     */
    private function ensureANewEndClientIsProspected(?OrganizationId $endClient, DealOrganizations $organizations): void
    {
        if (null === $endClient || (null !== $this->deal->endClient && $endClient->equals($this->deal->endClient))) {
            return;
        }
        self::ensureProspected($this->accountId, [$endClient], $organizations);
    }

    /**
     * @throws NotAContactOfTheOrganization
     */
    private static function ensureTheInterlocutorIsAContact(AccountId $accountId, Deal $deal, Interlocutors $interlocutors): void
    {
        if (null !== $deal->interlocutor && !$interlocutors->isAContactOf($accountId, $deal->interlocutor, $deal->organization)) {
            throw NotAContactOfTheOrganization::refused($deal->interlocutor);
        }
    }
}
