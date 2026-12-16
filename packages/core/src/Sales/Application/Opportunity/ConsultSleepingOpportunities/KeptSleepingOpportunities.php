<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity\ConsultSleepingOpportunities;

final class KeptSleepingOpportunities implements ConsultSleepingOpportunitiesOutput
{
    public private(set) ?SleepingOpportunities $sleeping = null;

    public function present(SleepingOpportunities $sleeping): void
    {
        $this->sleeping = $sleeping;
    }
}
