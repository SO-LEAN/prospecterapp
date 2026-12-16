<?php

declare(strict_types=1);

namespace App\Opportunities\Input;

use OpenApi\Attributes as OA;
use Prospecter\Core\Sales\Application\Opportunity\ReviseOpportunity\ReviseOpportunity;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * An opportunity's corrected name, end client, interlocutor and engagement, and its notes. What is left out is taken off.
 */
final readonly class OpportunityRevisionInput
{
    public const int MAX_NOTES = 5000;

    public function __construct(
        public string $name = '',
        #[Assert\Uuid]
        #[OA\Property(description: 'The end client, when the organization dealt with is an IT services company')]
        public ?string $endClientId = null,
        #[Assert\Uuid]
        #[OA\Property(description: 'The contact it deals with, a contact of its organization')]
        public ?string $interlocutorId = null,
        #[OA\Property(description: 'The daily rate, in euro cents')]
        public ?int $dailyRate = null,
        #[Assert\Date]
        #[OA\Property(description: 'The day it would start, `Y-m-d`', format: 'date')]
        public ?string $startsOn = null,
        #[OA\Property(description: 'How many days it would last')]
        public ?int $days = null,
        #[Assert\Length(max: self::MAX_NOTES)]
        #[OA\Property(description: 'Free text that keeps the opportunity\'s context. Blank notes are none')]
        public ?string $notes = null,
    ) {
    }

    public function revisionOf(string $memberId, string $id, \DateTimeImmutable $at): ReviseOpportunity
    {
        return new ReviseOpportunity(
            memberId: $memberId,
            opportunityId: $id,
            name: $this->name,
            endClientId: $this->endClientId,
            interlocutorId: $this->interlocutorId,
            dailyRate: $this->dailyRate,
            startsOn: OpportunityInput::dayOf($this->startsOn),
            days: $this->days,
            notes: $this->notes,
            executedAt: $at,
        );
    }
}
