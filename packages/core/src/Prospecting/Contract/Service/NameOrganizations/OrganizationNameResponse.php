<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Service\NameOrganizations;

/**
 * The published language of an organization's name (ADR 0045, 0263).
 */
final readonly class OrganizationNameResponse
{
    public function __construct(
        public string $organizationId,
        public string $name,
    ) {
    }
}
