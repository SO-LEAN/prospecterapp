<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity\ConsultOpportunities;

use Prospecter\Core\SharedKernel\Application\Handler\OutputPort;

interface ConsultOpportunitiesOutput extends OutputPort
{
    /**
     * @param list<OpportunityInList> $opportunities
     */
    public function present(array $opportunities): void;
}
