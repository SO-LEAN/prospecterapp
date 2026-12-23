<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\ListOrganizationsToLocate;

use Prospecter\Core\Prospecting\Application\Organization\SearchProspectedOrganizations\FoundOrganizationPage;

final class KeptOrganizationsToLocate implements ListOrganizationsToLocateOutput
{
    public private(set) FoundOrganizationPage $page;

    public function present(FoundOrganizationPage $page): void
    {
        $this->page = $page;
    }
}
