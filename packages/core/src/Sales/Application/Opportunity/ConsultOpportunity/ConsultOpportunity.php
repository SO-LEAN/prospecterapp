<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity\ConsultOpportunity;

final readonly class ConsultOpportunity
{
    public function __construct(
        public string $memberId,
        public string $opportunityId,
    ) {
    }
}
