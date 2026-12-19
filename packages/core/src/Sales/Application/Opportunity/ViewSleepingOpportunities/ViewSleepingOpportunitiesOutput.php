<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity\ViewSleepingOpportunities;

use Prospecter\Core\SharedKernel\Application\Handler\OutputPort;

interface ViewSleepingOpportunitiesOutput extends OutputPort
{
    public function present(SleepingOpportunities $sleeping): void;
}
