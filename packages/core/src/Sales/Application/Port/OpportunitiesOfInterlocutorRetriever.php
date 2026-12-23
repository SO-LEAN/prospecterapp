<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Port;

use Prospecter\Core\Sales\Domain\Model\ContactId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

interface OpportunitiesOfInterlocutorRetriever
{
    /**
     * @return list<string> the opportunities' ids
     */
    public function naming(AccountId $accountId, ContactId $interlocutor): array;
}
