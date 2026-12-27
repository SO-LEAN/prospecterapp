<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Service\NameOrganizations;

final readonly class OrganizationNameResponse
{
    public function __construct(
        public string $organizationId,
        public string $name,
    ) {
    }
}
