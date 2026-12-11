<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity;

/**
 * An opportunity as the account's members read it (ADR 0263). It names its interlocutor by id only: PersonalData says
 * who they are.
 */
final readonly class OpportunitySheet
{
    /**
     * @param string             $stage           the stage it reached: `discovery`, `qualification`, `proposal`,
     *                                            `clientInterviews` or `negotiation`
     * @param int|null           $dailyRate       in euro cents
     * @param int|null           $estimatedAmount the daily rate times the days, in euro cents
     * @param list<StageInSheet> $stages          each stage it went through, in order
     * @param string|null        $outcome         `won` or `lost`, null while open
     * @param string|null        $lossReason      `price`, `timing`, `anotherCandidateChosen`, `projectAbandoned` or `other`
     * @param list<string>       $possibleIntents the names of the intents its state allows (`MoveOpportunity`,
     *                                            `WinOpportunity`, `LoseOpportunity`, `ReviseOpportunity`,
     *                                            `EraseOpportunity`)
     */
    public function __construct(
        public string $id,
        public string $accountId,
        public string $name,
        public string $organizationId,
        public string $organizationName,
        public ?string $endClientId,
        public ?string $endClientName,
        public ?string $interlocutorId,
        public ?string $openedFromExchangeId,
        public string $stage,
        public ?int $dailyRate,
        public ?\DateTimeImmutable $startsOn,
        public ?int $days,
        public ?int $estimatedAmount,
        public array $stages,
        public ?string $outcome,
        public ?string $lossReason,
        public ?string $lossComment,
        public ?\DateTimeImmutable $closedAt,
        public array $possibleIntents,
        public string $authorId,
        public \DateTimeImmutable $createdAt,
        public \DateTimeImmutable $modifiedAt,
    ) {
    }

    /**
     * Its organizations under the names Prospecting gives them now. One the account no longer prospects keeps the name
     * the opportunity kept for it (ADR 0263).
     *
     * @param array<string, string> $names the name of each organization the account prospects, by its id
     */
    #[\NoDiscard]
    public function namedAsProspectingNamesThem(array $names): self
    {
        return clone ($this, [
            'organizationName' => $names[$this->organizationId] ?? $this->organizationName,
            'endClientName' => null === $this->endClientId ? null : $names[$this->endClientId] ?? $this->endClientName,
        ]);
    }
}
