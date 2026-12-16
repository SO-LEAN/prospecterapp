<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Port;

use Prospecter\Core\Prospecting\Application\Agenda\ConsultHeldExchanges\HeldExchange;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * Reads, from a contact's timeline, the exchanges their follow-up is computed from (ADR 0088).
 */
interface ContactFollowUpSourceRetriever
{
    /**
     * Returns the account's exchanges with the contact back to the latest conversation, or all of them without one.
     * They hold the contact's last exchange held and what their status needs. The timeline may lag behind the latest
     * changes.
     *
     * @return list<HeldExchange>
     */
    public function exchangesWith(AccountId $accountId, ContactId $contact): array;
}
