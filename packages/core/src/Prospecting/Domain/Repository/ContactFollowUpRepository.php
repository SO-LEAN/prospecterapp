<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Repository;

use Prospecter\Core\Prospecting\Domain\Model\ContactFollowUp;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * The follow-up of each contact of an account, a projection that can be recomputed.
 */
interface ContactFollowUpRepository
{
    public function save(ContactFollowUp $followUp): void;

    /**
     * Returns the follow-ups of those of the account's contacts that have one, in no particular order.
     *
     * @param list<ContactId> $contacts
     *
     * @return list<ContactFollowUp>
     */
    public function ofContacts(AccountId $accountId, array $contacts): array;
}
