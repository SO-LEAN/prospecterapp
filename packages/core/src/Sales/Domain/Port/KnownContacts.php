<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Domain\Port;

use Prospecter\Core\Sales\Domain\Model\ContactId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

interface KnownContacts
{
    public function isAContactOf(AccountId $accountId, ContactId $contact): bool;
}
