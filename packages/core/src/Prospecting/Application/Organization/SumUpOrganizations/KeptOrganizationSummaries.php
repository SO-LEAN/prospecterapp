<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\SumUpOrganizations;

use Prospecter\Core\Prospecting\Application\Organization\SearchProspectedOrganizations\FoundOrganization;

final class KeptOrganizationSummaries implements SumUpOrganizationsOutput
{
    /**
     * @var list<FoundOrganization>
     */
    public private(set) array $organizations = [];

    public function present(array $organizations): void
    {
        $this->organizations = $organizations;
    }
}
