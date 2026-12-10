<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Domain\Model;

use Prospecter\Core\Sales\Domain\Event\OpportunityLost;
use Prospecter\Core\Sales\Domain\Event\OpportunityMoved;
use Prospecter\Core\Sales\Domain\Event\OpportunityOpened;
use Prospecter\Core\Sales\Domain\Event\OpportunityWon;
use Prospecter\Core\Sales\Domain\Exception\ClosedOpportunity;
use Prospecter\Core\Sales\Domain\Exception\NotAContactOfTheOrganization;
use Prospecter\Core\Sales\Domain\Port\Interlocutors;
use Prospecter\Core\SharedKernel\Domain\Event\RecordsEvents;
use Prospecter\Core\SharedKernel\Domain\Event\ReleasesEvents;
use Prospecter\Core\SharedKernel\Domain\Gesture\Gesture;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * Aggregate root: a deal a member declares with an organization of their account, from its discovery to its closing,
 * won or lost (ADR 0263). It keeps each stage it entered with its moment. A closed opportunity is never reopened.
 */
final class Opportunity implements ReleasesEvents
{
    use RecordsEvents;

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
     * Forward or back, to any stage. It enters the stage at this moment. Its current stage changes nothing.
     *
     * @throws ClosedOpportunity
     */
    public function moveTo(OpportunityStage $stage, MemberId $by, \DateTimeImmutable $at): void
    {
        $this->ensureItIsOpen();
        if ($stage === $this->stage) {
            return;
        }
        $this->recordThat(new OpportunityMoved($this->accountId, $by, $this->id, $this->stage, $stage, $at));
        $this->stage = $stage;
        $this->stages[] = new StageEntry($stage, $at);
        $this->modifiedAt = $at;
    }

    /**
     * It keeps the stage it had reached.
     *
     * @throws ClosedOpportunity
     */
    public function win(MemberId $by, \DateTimeImmutable $at): void
    {
        $this->close(Outcome::won($at), $at);
        $this->recordThat(new OpportunityWon($this->accountId, $by, $this->id, $this->stage, $at));
    }

    /**
     * Nobody loses it when the organization it deals with stops being prospected.
     *
     * @throws ClosedOpportunity
     */
    public function lose(LossReason $reason, ?string $comment, ?MemberId $by, \DateTimeImmutable $at): void
    {
        $this->close(Outcome::lost($reason, $comment, $at), $at);
        $this->recordThat(new OpportunityLost($this->accountId, $by, $this->id, $reason, $at));
    }

    public function id(): OpportunityId
    {
        return $this->id;
    }

    public function accountId(): AccountId
    {
        return $this->accountId;
    }

    /**
     * @throws ClosedOpportunity
     */
    private function close(Outcome $outcome, \DateTimeImmutable $at): void
    {
        $this->ensureItIsOpen();
        $this->outcome = $outcome;
        $this->modifiedAt = $at;
    }

    /**
     * @throws ClosedOpportunity
     */
    private function ensureItIsOpen(): void
    {
        if (null !== $this->outcome) {
            throw ClosedOpportunity::refused($this->id);
        }
    }

    /**
     * @throws NotAContactOfTheOrganization
     */
    private static function ensureTheInterlocutorIsAContact(AccountId $accountId, Deal $deal, Interlocutors $interlocutors): void
    {
        if (null !== $deal->interlocutor && !$interlocutors->isAContactOf($accountId, $deal->interlocutor, $deal->organization->id)) {
            throw NotAContactOfTheOrganization::refused($deal->interlocutor);
        }
    }
}
