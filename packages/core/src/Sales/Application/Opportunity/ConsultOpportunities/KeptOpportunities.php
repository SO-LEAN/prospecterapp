<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity\ConsultOpportunities;

final class KeptOpportunities implements ConsultOpportunitiesOutput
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
