<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Port;

use Prospecter\Core\Prospecting\Application\Contact\ContactFollowUps;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

interface ContactFollowUpRetriever
{
    /**
     * @param list<ContactId> $contacts
     */
    public function ofContacts(AccountId $accountId, array $contacts): ContactFollowUps;
}
