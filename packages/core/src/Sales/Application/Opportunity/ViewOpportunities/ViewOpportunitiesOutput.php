<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity\ViewOpportunities;

use Prospecter\Core\SharedKernel\Application\Handler\OutputPort;

interface ViewOpportunitiesOutput extends OutputPort
{
    /**
     * @param list<OpportunityInList> $opportunities
     */
    public function present(array $opportunities): void;
}
