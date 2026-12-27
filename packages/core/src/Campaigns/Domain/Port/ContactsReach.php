<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Domain\Port;

use Prospecter\Core\Campaigns\Domain\Model\ContactFact;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

interface ContactsReach
{
    /**
     * @return iterable<ContactFact>
     */
    public function of(AccountId $accountId): iterable;
}
