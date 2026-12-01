<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Port;

use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * Reads which exchanges a fact concerns, by their ids, without restoring them (ADR 0088). A policy reads them to send
 * one command per exchange (ADR 0243).
 */
interface ExchangeIdsRetriever
{
    /**
     * Returns the ids of the account's exchanges with the contact, in no particular order.
     *
     * @return list<string>
     */
    public function withContact(ContactId $contact, AccountId $accountId): array;

    /**
     * Returns the ids of the exchanges kept for the organization, in no particular order.
     *
     * @return list<string>
     */
    public function keptFor(OrganizationId $organization): array;
}
