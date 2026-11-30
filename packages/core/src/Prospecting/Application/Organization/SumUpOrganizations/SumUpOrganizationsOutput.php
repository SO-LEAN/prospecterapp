<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\SumUpOrganizations;

use Prospecter\Core\Prospecting\Application\Organization\SearchProspectedOrganizations\FoundOrganization;
use Prospecter\Core\SharedKernel\Application\Handler\OutputPort;

interface SumUpOrganizationsOutput extends OutputPort
{
    /**
     * @param list<FoundOrganization> $organizations in the order asked for, without those the account does not prospect
     */
    public function present(array $organizations): void;
}
