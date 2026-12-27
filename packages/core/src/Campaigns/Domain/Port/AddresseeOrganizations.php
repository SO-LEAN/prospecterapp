<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Domain\Port;

use Prospecter\Core\Campaigns\Domain\Model\AddresseeOrganization;
use Prospecter\Core\Campaigns\Domain\Model\ContactId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

interface AddresseeOrganizations
{
    /**
     * @return list<AddresseeOrganization>
     */
    public function of(AccountId $accountId, ContactId $contact): array;
}
