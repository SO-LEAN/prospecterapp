<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Domain\Port;

use Prospecter\Core\Campaigns\Domain\Model\OrganizationFact;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

interface OrganizationsAndTheirContacts
{
    /**
     * @return iterable<OrganizationFact>
     */
    public function of(AccountId $accountId): iterable;
}
