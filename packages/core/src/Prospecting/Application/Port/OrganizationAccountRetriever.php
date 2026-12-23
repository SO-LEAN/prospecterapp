<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Port;

use Prospecter\Core\Prospecting\Application\Organization\OrganizationAccounts;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;

interface OrganizationAccountRetriever
{
    /**
     * @param list<OrganizationId> $ids
     */
    public function ofIds(array $ids): OrganizationAccounts;
}
