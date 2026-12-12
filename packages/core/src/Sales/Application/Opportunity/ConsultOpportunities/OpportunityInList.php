<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity\ConsultOpportunities;

use Prospecter\Core\Sales\Application\Opportunity\OpportunitySheet;

/**
 * An opportunity in an organization's or a contact's list. When the organization is its end client, it came through
 * the organization it deals with.
 */
final readonly class OpportunityInList
{
    public function __construct(
        public OpportunitySheet $opportunity,
        public ?string $viaOrganizationId = null,
        public ?string $viaOrganizationName = null,
    ) {
    }
}
