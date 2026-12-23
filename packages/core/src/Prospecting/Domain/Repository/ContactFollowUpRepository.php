<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Repository;

use Prospecter\Core\Prospecting\Domain\Model\ContactFollowUp;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

interface ContactFollowUpRepository
{
    public function save(ContactFollowUp $followUp): void;

    /**
     * @param list<ContactId> $contacts
     *
     * @return list<ContactFollowUp> in no order
     */
    public function ofContacts(AccountId $accountId, array $contacts): array;
}
