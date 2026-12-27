<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Policy;

use Prospecter\Core\Prospecting\Application\Organization\TrackOpportunity\TrackOpportunity;
use Prospecter\Core\Prospecting\Domain\Model\OpportunityState;
use Prospecter\Core\Sales\Contract\Event\OpportunityFactsChanged;
use Prospecter\Core\SharedKernel\Application\Handler\Policy;

/**
 * A fact recorded before the facts named an organization asks for nothing: `app:follow-ups:rebuild` reads those
 * opportunities again.
 */
final readonly class TrackOpportunityPolicy implements Policy
{
    public function __invoke(OpportunityFactsChanged $facts): ?TrackOpportunity
    {
        if (null === $facts->organizationId) {
            return null;
        }

        return new TrackOpportunity(
            accountId: $facts->accountId,
            organizationId: $facts->organizationId,
            opportunityId: $facts->opportunityId,
            state: self::stateOf($facts)->value,
            revision: $facts->revision,
            executedAt: $facts->occurredAt,
            interlocutorId: $facts->interlocutorId,
        );
    }

    private static function stateOf(OpportunityFactsChanged $facts): OpportunityState
    {
        return match (true) {
            !$facts->present => OpportunityState::Erased,
            null === $facts->outcome => OpportunityState::Open,
            default => OpportunityState::from($facts->outcome),
        };
    }
}
