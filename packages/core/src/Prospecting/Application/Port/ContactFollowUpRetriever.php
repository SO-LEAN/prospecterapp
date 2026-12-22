<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Port;

use Prospecter\Core\Prospecting\Application\Contact\ContactFollowUps;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * Reads the follow-ups an account keeps for some of its contacts, without restoring them (ADR 0088).
 */
interface ContactFollowUpRetriever
{
    /**
     * Returns the follow-ups of those of the contacts that have one in the account, in no particular order.
     *
     * @param list<ContactId> $contacts
     */
    public function ofContacts(AccountId $accountId, array $contacts): ContactFollowUps;
}
