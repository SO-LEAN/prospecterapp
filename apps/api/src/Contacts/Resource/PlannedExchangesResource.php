<?php

declare(strict_types=1);

namespace App\Contacts\Resource;

final readonly class PlannedExchangesResource
{
    /**
     * @param list<OrganizationExchangeResource> $items the soonest first
     */
    public function __construct(
        public array $items,
    ) {
    }
}
