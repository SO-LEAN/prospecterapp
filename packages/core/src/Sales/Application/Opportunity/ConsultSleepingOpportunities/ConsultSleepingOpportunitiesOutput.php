<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity\ConsultSleepingOpportunities;

use Prospecter\Core\SharedKernel\Application\Handler\OutputPort;

interface ConsultSleepingOpportunitiesOutput extends OutputPort
{
    public function present(SleepingOpportunities $sleeping): void;
}
