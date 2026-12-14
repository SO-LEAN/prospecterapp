<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Port;

use Prospecter\Core\Prospecting\Domain\Model\OpportunityId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * The opportunities an account won, as Sales keeps them (ADR 0263).
 */
interface WonOpportunities
{
    /**
     * @return array<string, list<OpportunityId>> the opportunities won, by the id of the organization each deals with
     */
    public function byOrganizationOf(AccountId $accountId): array;
}
