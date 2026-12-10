<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Service\NameOrganizations;

final class KeptOrganizationNames implements NameOrganizationsOutput
{
    /**
     * @var list<OrganizationNameResponse>
     */
    public private(set) array $organizations = [];

    /**
     * @param list<OrganizationNameResponse> $organizations
     */
    public function present(array $organizations): void
    {
        $this->organizations = $organizations;
    }
}
