<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\SearchProspectedOrganizations;

final class KeptOrganizationPage implements SearchProspectedOrganizationsOutput
{
    public private(set) FoundOrganizationPage $page;

    public function present(FoundOrganizationPage $page): void
    {
        $this->page = $page;
    }
}
