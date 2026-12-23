<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Identification\RecognizeCallingOrganization;

use Prospecter\Core\Prospecting\Application\OrganizationSheet;

final class KeptCallingOrganizations implements RecognizeCallingOrganizationOutput
{
    /**
     * @var list<OrganizationSheet>
     */
    public private(set) array $organizations;

    /**
     * @param list<OrganizationSheet> $organizations
     */
    public function present(array $organizations): void
    {
        $this->organizations = $organizations;
    }
}
