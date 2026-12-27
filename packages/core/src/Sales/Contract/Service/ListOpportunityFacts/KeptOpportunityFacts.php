<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Contract\Service\ListOpportunityFacts;

final class KeptOpportunityFacts implements ListOpportunityFactsOutput
{
    /**
     * @var list<OpportunityFactsResponse>
     */
    public private(set) array $facts = [];
    public private(set) ?string $next = null;

    /**
     * @param list<OpportunityFactsResponse> $facts
     */
    public function present(array $facts, ?string $next): void
    {
        $this->facts = $facts;
        $this->next = $next;
    }
}
