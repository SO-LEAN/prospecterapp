<?php

declare(strict_types=1);

namespace Tests\App\Double;

use Prospecter\Core\Sales\Domain\Model\ContactId;
use Prospecter\Core\Sales\Domain\Model\OrganizationId;
use Prospecter\Core\Sales\Domain\Port\Interlocutors;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * Lets an opportunity name any contact as its interlocutor, for the tests of its persistence, which Prospecting's
 * contacts do not concern.
 */
final readonly class EveryContactIsAnInterlocutor implements Interlocutors
{
    public function isAContactOf(AccountId $accountId, ContactId $contact, OrganizationId $organization): bool
    {
        return true;
    }
}
