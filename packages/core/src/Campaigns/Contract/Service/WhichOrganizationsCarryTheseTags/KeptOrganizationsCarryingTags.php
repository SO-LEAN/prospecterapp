<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Contract\Service\WhichOrganizationsCarryTheseTags;

final class KeptOrganizationsCarryingTags implements WhichOrganizationsCarryTheseTagsOutput
{
    /**
     * @var list<string>
     */
    public private(set) array $organizationIds = [];

    /**
     * @param list<string> $organizationIds
     */
    public function present(array $organizationIds): void
    {
        $this->organizationIds = $organizationIds;
    }
}
