<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity\ConsultOpportunity;

use Prospecter\Core\Sales\Application\Opportunity\OpportunitySheet;

final class KeptOpportunity implements ConsultOpportunityOutput
{
    public private(set) ?OpportunitySheet $opportunity = null;

    public function present(OpportunitySheet $opportunity): void
    {
        $this->opportunity = $opportunity;
    }
}
