<?php

declare(strict_types=1);

namespace App\Opportunities\Input;

use OpenApi\Attributes as OA;
use Prospecter\Core\Sales\Application\Opportunity\OpenOpportunity\OpenOpportunity;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * An opportunity to open, from an organization or from an exchange with one (ADR 0263).
 */
final readonly class OpportunityInput
{
    public function __construct(
        #[OA\Property(description: 'Its name, which the member chooses')]
        public string $name = '',
        #[Assert\Uuid]
        #[OA\Property(description: 'The organization it deals with. Without it, the exchange\'s organization')]
        public ?string $organizationId = null,
        #[Assert\Uuid]
        #[OA\Property(description: 'The exchange it is opened from. It is linked to it')]
        public ?string $exchangeId = null,
        #[Assert\Uuid]
        #[OA\Property(description: 'The end client, when the organization dealt with is an IT services company')]
        public ?string $endClientId = null,
        #[Assert\Uuid]
        #[OA\Property(description: 'The contact it deals with, a contact of the organization. Without it, the exchange\'s contact')]
        public ?string $interlocutorId = null,
        #[OA\Property(description: 'The daily rate, in euro cents')]
        public ?int $dailyRate = null,
        #[Assert\Date]
        #[OA\Property(description: 'The day it would start, `Y-m-d`', format: 'date')]
        public ?string $startsOn = null,
        #[OA\Property(description: 'How many days it would last')]
        public ?int $days = null,
    ) {
    }

    public function openingOf(string $memberId, string $id, \DateTimeImmutable $at): OpenOpportunity
    {
        return new OpenOpportunity(
            memberId: $memberId,
            opportunityId: $id,
            name: $this->name,
            organizationId: $this->organizationId,
            exchangeId: $this->exchangeId,
            endClientId: $this->endClientId,
            interlocutorId: $this->interlocutorId,
            dailyRate: $this->dailyRate,
            startsOn: self::dayOf($this->startsOn),
            days: $this->days,
            executedAt: $at,
        );
    }

    public static function dayOf(?string $day): ?\DateTimeImmutable
    {
        return null === $day ? null : new \DateTimeImmutable($day);
    }
}
