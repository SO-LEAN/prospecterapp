<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Contract\Service\ListOpportunityFacts;

final readonly class OpportunityFactsResponse
{
    private const int NO_REVISION = 0;

    /**
     * @param list<string>             $stages          in the order entered: `discovery`, `qualification`, `proposal`,
     *                                                  `clientInterviews` or `negotiation`
     * @param list<\DateTimeImmutable> $stagesEnteredAt at the same position as their stage
     * @param string|null              $outcome         `won` or `lost`
     * @param string|null              $lossReason      `price`, `timing`, `anotherCandidateChosen`, `projectAbandoned` or `other`
     */
    public function __construct(
        public string $opportunityId,
        public ?string $organizationId,
        public int $revision,
        public bool $present,
        public array $stages,
        public array $stagesEnteredAt,
        public ?string $outcome,
        public ?string $lossReason,
        public ?\DateTimeImmutable $closedAt,
        public ?string $interlocutorId = null,
    ) {
    }

    /** Without an organization when the erasure was recorded before the facts named one. */
    public static function absent(string $opportunityId, ?string $organizationId): self
    {
        return new self($opportunityId, $organizationId, self::NO_REVISION, false, [], [], null, null, null);
    }
}
