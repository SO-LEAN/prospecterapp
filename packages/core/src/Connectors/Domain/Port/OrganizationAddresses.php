<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Domain\Port;

use Prospecter\Core\Connectors\Domain\Exception\UnknownOrganization;
use Prospecter\Core\Connectors\Domain\Model\OrganizationId;
use Prospecter\Core\SharedKernel\Domain\Contact\Email;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

interface OrganizationAddresses
{
    /**
     * None when the organization has no address.
     *
     * @throws UnknownOrganization unless the account prospects it
     */
    public function of(AccountId $accountId, OrganizationId $organization): ?Email;
}
