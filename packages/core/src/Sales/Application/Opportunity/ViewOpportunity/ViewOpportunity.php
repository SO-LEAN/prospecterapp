<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity\ViewOpportunity;

final readonly class ViewOpportunity
{
    public function __construct(
        public string $memberId,
        public string $opportunityId,
    ) {
    }
}
