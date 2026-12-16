<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\TrackOpportunity;

final readonly class TrackOpportunity
{
    /**
     * @param string  $state          a value of `OpportunityState`
     * @param int     $revision       the revision of the opportunity's facts, which grows with each change
     * @param ?string $interlocutorId the contact the account deals with, when the opportunity names one
     */
    public function __construct(
        public string $accountId,
        public string $organizationId,
        public string $opportunityId,
        public string $state,
        public int $revision,
        public \DateTimeImmutable $executedAt,
        public ?string $interlocutorId = null,
    ) {
    }
}
