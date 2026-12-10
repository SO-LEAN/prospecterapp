<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Domain\Port;

use Prospecter\Core\PersonalData\Domain\Model\PersonId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * Port: the contacts that wait for another member to attach them. Prospecting keeps who holds a contact until it is
 * attached (ADR 0146). The API answers through an anticorruption adapter, which asks once for all the contacts
 * (ADR 0089).
 */
interface ContactsOthersHold
{
    /**
     * @param list<PersonId> $contacts
     *
     * @return list<PersonId> those another member of the reader's account holds
     */
    public function heldByOthersAmong(array $contacts, MemberId $reader): array;
}
