<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Domain\Port;

use Prospecter\Core\Campaigns\Domain\Model\ContactId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

interface TaggableContacts
{
    /**
     * @param list<ContactId> $persons
     *
     * @return list<ContactId>
     */
    public function contactsAmong(array $persons, AccountId $accountId): array;
}
