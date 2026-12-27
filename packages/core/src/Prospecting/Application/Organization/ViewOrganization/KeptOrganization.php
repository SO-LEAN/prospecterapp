<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\ViewOrganization;

use Prospecter\Core\Prospecting\Application\OrganizationSheet;

final class KeptOrganization implements ViewOrganizationOutput
{
    public private(set) OrganizationSheet $organization;

    public function present(OrganizationSheet $organization): void
    {
        $this->organization = $organization;
    }
}
