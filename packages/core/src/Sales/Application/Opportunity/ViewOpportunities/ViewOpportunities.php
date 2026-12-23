<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity\ViewOpportunities;

final readonly class ViewOpportunities
{
    public function __construct(
        public string $memberId,
        public ?string $organizationId = null,
        public ?string $contactId = null,
    ) {
    }
}
