<?php

declare(strict_types=1);

namespace Prospecter\Core\Reporting\Application\RecordOpportunityFacts;

final readonly class RecordOpportunityFacts
{
    /**
     * @param list<string>             $stages          the stages the opportunity entered, in order, by their codes
     * @param list<\DateTimeImmutable> $stagesEnteredAt the moment it entered each of them, at the same position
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
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
