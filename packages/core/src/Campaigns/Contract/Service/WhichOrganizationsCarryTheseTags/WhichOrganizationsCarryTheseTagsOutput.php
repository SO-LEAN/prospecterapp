<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Contract\Service\WhichOrganizationsCarryTheseTags;

interface WhichOrganizationsCarryTheseTagsOutput
{
    /**
     * @param list<string> $organizationIds in no particular order
     */
    public function present(array $organizationIds): void;
}
