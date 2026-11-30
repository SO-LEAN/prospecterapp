<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\SumUpOrganizations;

/** The given organizations, each summed up as a list shows it, when the member's account prospects them. */
final readonly class SumUpOrganizations
{
    /**
     * @param list<string> $organizationIds
     */
    public function __construct(
        public string $prospectorId,
        public array $organizationIds,
    ) {
    }
}
