<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Contract\Service\ListOpportunityFacts;

interface ListOpportunityFactsOutput
{
    /**
     * @param list<OpportunityFactsResponse> $facts
     * @param string|null                    $next  null when this slice is the last
     */
    public function present(array $facts, ?string $next): void;
}
