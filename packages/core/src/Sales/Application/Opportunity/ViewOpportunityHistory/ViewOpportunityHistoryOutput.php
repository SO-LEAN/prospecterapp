<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity\ViewOpportunityHistory;

use Prospecter\Core\Sales\Application\Opportunity\OpportunityHistory;
use Prospecter\Core\SharedKernel\Application\Handler\OutputPort;

interface ViewOpportunityHistoryOutput extends OutputPort
{
    public function present(OpportunityHistory $history): void;
}
