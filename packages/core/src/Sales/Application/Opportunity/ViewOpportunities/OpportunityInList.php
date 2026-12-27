<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity\ViewOpportunities;

use Prospecter\Core\Sales\Application\Opportunity\OpportunitySheet;

final readonly class OpportunityInList
{
    public function __construct(
        public OpportunitySheet $opportunity,
        public ?string $viaOrganizationId = null,
    ) {
    }
}
