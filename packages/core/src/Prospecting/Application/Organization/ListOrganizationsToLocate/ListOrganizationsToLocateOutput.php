<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\ListOrganizationsToLocate;

use Prospecter\Core\Prospecting\Application\Organization\SearchProspectedOrganizations\FoundOrganizationPage;
use Prospecter\Core\SharedKernel\Application\Handler\OutputPort;

interface ListOrganizationsToLocateOutput extends OutputPort
{
    public function present(FoundOrganizationPage $page): void;
}
