<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Contract\Service\ListOpportunityFacts;

interface ListOpportunityFactsOutput
{
    /**
     * @param list<OpportunityFactsResponse> $facts none for an unknown account
     * @param string|null                    $next  the next slice's cursor, null when this slice is the last
     */
    public function present(array $facts, ?string $next): void;
}
