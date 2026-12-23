<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Service\NameOrganizations;

interface NameOrganizationsOutput
{
    /**
     * @param list<OrganizationNameResponse> $organizations in the order asked
     */
    public function present(array $organizations): void;
}
