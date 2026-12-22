<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Port;

use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

interface TaggedContactsRetriever
{
    /**
     * @return list<ContactTagSources> one per contact whose fact says it is kept, in no particular order
     */
    public function sourcesOfEveryContact(AccountId $accountId): array;
}
