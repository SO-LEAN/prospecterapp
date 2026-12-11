<?php

declare(strict_types=1);

namespace App\Opportunities\Resource;

use OpenApi\Attributes as OA;

/** An opportunity in an organization's or a contact's list. */
final readonly class ListedOpportunityResource
{
    public function __construct(
        public OpportunityResource $opportunity,
        #[OA\Property(description: 'The IT services company that brings it, when the listed organization is its end client')]
        public ?DealPartyResource $via,
    ) {
    }
}
