<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Contract\Event;

/**
 * The event's first version names no organization, and its second no interlocutor.
 */
final readonly class OpportunityFactsChanged
{
    /**
     * @param list<string>             $stages          in the order entered: `discovery`, `qualification`, `proposal`,
     *                                                  `clientInterviews` or `negotiation`
     * @param list<\DateTimeImmutable> $stagesEnteredAt at the same position as their stage
     * @param string|null              $outcome         `won` or `lost`
     * @param string|null              $lossReason      `price`, `timing`, `anotherCandidateChosen`, `projectAbandoned` or `other`
     */
    public function __construct(
        public string $accountId,
        public string $opportunityId,
        public int $revision,
        public bool $present,
        public array $stages,
        public array $stagesEnteredAt,
        public ?string $outcome,
        public ?string $lossReason,
        public ?\DateTimeImmutable $closedAt,
        public \DateTimeImmutable $occurredAt,
        public ?string $organizationId = null,
        public ?string $interlocutorId = null,
    ) {
    }
}
