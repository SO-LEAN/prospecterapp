<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Tagging\ConsultOrganizationTags;

final class KeptOrganizationTags implements ConsultOrganizationTagsOutput
{
    /** @var list<OrganizationTagsResponse> */
    public private(set) array $organizations = [];

    public function present(array $organizations): void
    {
        $this->organizations = $organizations;
    }
}
