<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Port;

use Prospecter\Core\Prospecting\Domain\Model\OrganizationOpportunities;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * The opportunities an account won, and those still open, as Sales keeps them (ADR 0263).
 */
interface ReportedOpportunities
{
    /**
     * @return array<string, OrganizationOpportunities> by the id of the organization each opportunity deals with
     */
    public function byOrganizationOf(AccountId $accountId): array;
}
