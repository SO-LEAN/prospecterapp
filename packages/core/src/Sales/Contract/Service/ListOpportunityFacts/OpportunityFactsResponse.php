<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Contract\Service\ListOpportunityFacts;

/**
 * An opportunity's facts, the part another context counts. They name the organization it deals with, and say whether
 * the account keeps the opportunity. They list the stages it entered, in order, by their codes, and the moment it
 * entered each one, at the same position. A closed opportunity gives its outcome (`won` or `lost`), its loss reason's
 * code when lost, and when it was closed. They name its interlocutor, the contact the account deals with, when it has
 * one. They give its state's revision, which each change increments.
 */
final readonly class OpportunityFactsResponse
{
    private const int NO_REVISION = 0;

    /**
     * @param list<string>             $stages
     * @param list<\DateTimeImmutable> $stagesEnteredAt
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

    /**
     * An erased opportunity's last facts. They still name the organization it dealt with, unless its erasure was
     * recorded before it named one.
     */
    public static function absent(string $opportunityId, ?string $organizationId): self
    {
        return new self($opportunityId, $organizationId, self::NO_REVISION, false, [], [], null, null, null);
    }
}
