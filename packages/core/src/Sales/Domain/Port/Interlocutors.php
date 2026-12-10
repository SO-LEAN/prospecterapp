<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Domain\Port;

use Prospecter\Core\Sales\Domain\Model\ContactId;
use Prospecter\Core\Sales\Domain\Model\OrganizationId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * Who may be an opportunity's interlocutor: a contact that Prospecting says the organization names (ADR 0045, 0263).
 */
interface Interlocutors
{
    public function isAContactOf(AccountId $accountId, ContactId $contact, OrganizationId $organization): bool;
}
