<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Contract\Service\WhichOrganizationsCarryTheseTags;

/**
 * Keeps the answer as it is, for a client that reads it rather than shows it (ADR 0085).
 */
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
