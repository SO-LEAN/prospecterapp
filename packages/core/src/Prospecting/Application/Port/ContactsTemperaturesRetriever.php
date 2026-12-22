<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Port;

use Prospecter\Core\Prospecting\Application\Contact\ContactsTemperatures;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * Reads what makes the account's contacts warm from their follow-ups, without restoring them (ADR 0088).
 */
interface ContactsTemperaturesRetriever
{
    /**
     * @param list<ContactId> $contacts
     */
    public function of(AccountId $accountId, array $contacts): ContactsTemperatures;
}
