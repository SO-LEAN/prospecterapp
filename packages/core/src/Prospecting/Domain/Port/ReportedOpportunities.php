<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Port;

use Prospecter\Core\Prospecting\Domain\Model\OrganizationOpportunities;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

interface ReportedOpportunities
{
    /**
     * @return array<string, OrganizationOpportunities> by organization id
     */
    public function byOrganizationOf(AccountId $accountId): array;
}
