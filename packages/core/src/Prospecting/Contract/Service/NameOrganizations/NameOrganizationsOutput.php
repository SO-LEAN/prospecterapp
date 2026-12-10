<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Service\NameOrganizations;

interface NameOrganizationsOutput
{
    /**
     * @param list<OrganizationNameResponse> $organizations the account's prospected organizations among those asked, in the given order
     */
    public function present(array $organizations): void;
}
