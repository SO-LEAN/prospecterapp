<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity\ConsultOpportunityHistory;

use Prospecter\Core\Sales\Application\Opportunity\OpportunitySheet;

/**
 * A slice of the member's closed opportunities, the last closed first.
 */
final readonly class OpportunityHistory
{
    /**
     * @param list<OpportunitySheet> $opportunities
     * @param string|null            $next          the last opportunity shown, when more follow it
     */
    public function __construct(
        public array $opportunities,
        public ?string $next,
    ) {
    }
}
