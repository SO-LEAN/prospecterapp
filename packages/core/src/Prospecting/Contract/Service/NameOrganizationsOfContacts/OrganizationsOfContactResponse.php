<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Service\NameOrganizationsOfContacts;

final readonly class OrganizationsOfContactResponse
{
    /**
     * @param list<OrganizationOfContactResponse> $organizations
     */
    public function __construct(
        public string $personId,
        public array $organizations,
    ) {
    }
}
