<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity\ConsultOpportunityHistory;

final class KeptOpportunityHistory implements ConsultOpportunityHistoryOutput
{
    public private(set) ?OpportunityHistory $history = null;

    public function present(OpportunityHistory $history): void
    {
        $this->history = $history;
    }
}
