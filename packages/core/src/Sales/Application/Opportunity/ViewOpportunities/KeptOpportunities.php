<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity\ViewOpportunities;

final class KeptOpportunities implements ViewOpportunitiesOutput
{
    /**
     * @var list<OpportunityInList>|null
     */
    public private(set) ?array $opportunities = null;

    public function present(array $opportunities): void
    {
        $this->opportunities = $opportunities;
    }
}
