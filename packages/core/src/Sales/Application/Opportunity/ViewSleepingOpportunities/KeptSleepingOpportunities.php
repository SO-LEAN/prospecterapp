<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity\ViewSleepingOpportunities;

use Prospecter\Core\Sales\Application\Opportunity\OpenOpportunities;

final class KeptSleepingOpportunities implements ViewSleepingOpportunitiesOutput
{
    public private(set) ?OpenOpportunities $open = null;

    public function present(OpenOpportunities $open): void
    {
        $this->open = $open;
    }
}
