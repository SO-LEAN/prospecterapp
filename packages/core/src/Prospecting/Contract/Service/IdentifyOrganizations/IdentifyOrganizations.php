<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Service\IdentifyOrganizations;

final readonly class IdentifyOrganizations
{
    /**
     * @param list<OrganizationClues> $clues
     */
    public function __construct(
        public string $prospectorId,
        public array $clues,
    ) {
    }
}
