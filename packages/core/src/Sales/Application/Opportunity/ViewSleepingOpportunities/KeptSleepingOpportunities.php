<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity\ViewSleepingOpportunities;

final class KeptSleepingOpportunities implements ViewSleepingOpportunitiesOutput
{
    public private(set) ?SleepingOpportunities $sleeping = null;

    public function present(SleepingOpportunities $sleeping): void
    {
        $this->sleeping = $sleeping;
    }
}
