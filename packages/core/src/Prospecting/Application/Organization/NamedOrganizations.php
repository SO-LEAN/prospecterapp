<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization;

use Prospecter\Core\Prospecting\Application\Organization\SearchProspectedOrganizations\FoundOrganization;
use Prospecter\Core\Prospecting\Contract\Service\NameOrganizations\OrganizationNameResponse;

final readonly class NamedOrganizations
{
    /**
     * @param list<FoundOrganization> $organizations
     */
    public function __construct(public array $organizations)
    {
    }

    /**
     * @return list<OrganizationNameResponse>
     */
    #[\NoDiscard]
    public function names(): array
    {
        return array_map(static fn (FoundOrganization $organization): OrganizationNameResponse => new OrganizationNameResponse($organization->id, $organization->fullName), $this->organizations);
    }
}
