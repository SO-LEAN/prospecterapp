<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Policy;

use Prospecter\Core\Prospecting\Application\Organization\TrackWonOpportunity\TrackWonOpportunity;
use Prospecter\Core\Sales\Contract\Event\OpportunityFactsChanged;
use Prospecter\Core\SharedKernel\Application\Handler\Policy;

/**
 * When Sales tells of an opportunity won, or erased, the follow-up of the organization it deals with is recomputed.
 * A won opportunity stays won, so an opportunity still open or lost asks for nothing. Nor does a fact that names no
 * organization, from before the facts named it: `app:follow-ups:rebuild` reads those opportunities again.
 */
final readonly class TrackWonOpportunityPolicy implements Policy
{
    private const string WON = 'won';

    public function __invoke(OpportunityFactsChanged $facts): ?TrackWonOpportunity
    {
        $won = self::WON === $facts->outcome;

        if (null === $facts->organizationId || ($facts->present && !$won)) {
            return null;
        }

        return new TrackWonOpportunity(
            accountId: $facts->accountId,
            organizationId: $facts->organizationId,
            opportunityId: $facts->opportunityId,
            won: $won,
            executedAt: $facts->occurredAt,
        );
    }
}
