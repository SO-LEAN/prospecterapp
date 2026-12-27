<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Port;

use Prospecter\Core\Campaigns\Domain\Model\ContactId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

interface ContactTagsRetriever
{
    /**
     * @param list<ContactId> $contacts
     *
     * @return list<ContactTagSources> one per contact, in the given order
     */
    public function sourcesOf(AccountId $accountId, array $contacts): array;
}
