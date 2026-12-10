<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Port;

use Prospecter\Core\Sales\Domain\Model\ContactId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * The opportunities a reaction applies a fact of a contact to (ADR 0243).
 */
interface OpportunitiesOfInterlocutorRetriever
{
    /**
     * @return list<string> the ids of the account's opportunities that name the contact as their interlocutor
     */
    public function naming(AccountId $accountId, ContactId $interlocutor): array;
}
