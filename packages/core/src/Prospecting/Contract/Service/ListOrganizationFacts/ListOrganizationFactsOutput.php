<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Service\ListOrganizationFacts;

interface ListOrganizationFactsOutput
{
    /**
     * @param list<OrganizationFactsResponse> $facts
     * @param string|null                     $next  null when this slice is the last
     */
    public function present(array $facts, ?string $next): void;
}
