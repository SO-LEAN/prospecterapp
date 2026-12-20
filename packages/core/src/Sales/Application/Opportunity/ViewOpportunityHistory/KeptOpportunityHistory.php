<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity\ViewOpportunityHistory;

use Prospecter\Core\Sales\Application\Opportunity\OpportunityHistory;

final class KeptOpportunityHistory implements ViewOpportunityHistoryOutput
{
    public private(set) ?OpportunityHistory $history = null;

    public function present(OpportunityHistory $history): void
    {
        $this->history = $history;
    }
}
