<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Port;

use Prospecter\Core\Prospecting\Application\Contact\ProposeOrganizationToAttach\ProposedOrganization;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

interface ProposedOrganizationRetriever
{
    /**
     * The first in the order of their ids.
     */
    public function firstWithEmailDomain(AccountId $accountId, string $domain): ?ProposedOrganization;
}
