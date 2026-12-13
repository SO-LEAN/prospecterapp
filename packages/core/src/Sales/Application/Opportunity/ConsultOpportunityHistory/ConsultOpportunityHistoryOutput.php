<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity\ConsultOpportunityHistory;

use Prospecter\Core\SharedKernel\Application\Handler\OutputPort;

interface ConsultOpportunityHistoryOutput extends OutputPort
{
    public function present(OpportunityHistory $history): void;
}
