<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Model;

final readonly class OrganizationOpportunities
{
    /**
     * @param list<OpportunityId>   $won
     * @param list<OpenOpportunity> $open
     */
    public function __construct(public array $won = [], public array $open = [])
    {
    }
}
