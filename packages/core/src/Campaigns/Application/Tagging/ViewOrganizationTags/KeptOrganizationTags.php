<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Tagging\ViewOrganizationTags;

use Prospecter\Core\Campaigns\Application\Port\OrganizationTagSources;

final class KeptOrganizationTags implements ViewOrganizationTagsOutput
{
    /** @var list<OrganizationTagSources> */
    public private(set) array $organizations = [];

    public function present(array $organizations): void
    {
        $this->organizations = $organizations;
    }
}
