<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity\ViewOpportunity;

use Prospecter\Core\Sales\Application\Opportunity\OpportunitySheet;
use Prospecter\Core\SharedKernel\Application\Handler\OutputPort;

interface ViewOpportunityOutput extends OutputPort
{
    public function present(OpportunitySheet $opportunity): void;
}
