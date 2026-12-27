<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Port;

use Prospecter\Core\Prospecting\Application\Contact\ContactWaitingToAttach;
use Prospecter\Core\Prospecting\Application\Contact\HoldersOfContactsToAttach;
use Prospecter\Core\Prospecting\Application\ContactToAttachInList;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

interface ContactsToAttachRetriever
{
    /**
     * The first one to be erased comes first.
     *
     * @return list<ContactToAttachInList>
     */
    public function heldBy(MemberId $holder): array;

    public function findHeldBy(MemberId $holder, ContactId $person): ?ContactToAttachInList;

    /**
     * @param list<ContactId> $persons
     */
    public function holdersOf(array $persons, AccountId $accountId): HoldersOfContactsToAttach;

    public function findWaiting(ContactId $person, AccountId $accountId): ?ContactWaitingToAttach;

    /**
     * @return list<string>
     */
    public function leftUnattachedAt(\DateTimeImmutable $at): array;
}
