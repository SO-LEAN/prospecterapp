<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\ListOrganizationsToLocate;

use Prospecter\Core\Prospecting\Application\Organization\SearchProspectedOrganizations\FoundOrganizationPage;

/**
 * Keeps the answer as it is, for a client that reads it instead of showing it (ADR 0085).
 */
final class KeptOrganizationsToLocate implements ListOrganizationsToLocateOutput
{
    public private(set) FoundOrganizationPage $page;

    public function present(FoundOrganizationPage $page): void
    {
        $this->page = $page;
    }
}
